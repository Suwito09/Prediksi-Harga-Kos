#!/usr/bin/env python3
"""Gabungkan 178 listing detail + batch 179-241 + batch termurah 198
menjadi satu CSV dataset latih. Dedup berdasarkan nama yang dinormalisasi.
Dijalankan ulang secara deterministik; jalankan dari root proyek:
    python3 data/build_merged_csv.py
"""
import csv
import re
import sys

BASE = 'data/mamikos-surabaya-178-detail-2026-11-29.csv'
BATCH2 = 'data/batch-179-241-raw.txt'
BATCH3 = 'data/batch-termurah-198-raw.txt'
OUT = None  # diisi setelah hitung jumlah akhir

MEDIAN_SIZE = {'Standar': 9.0, 'Deluxe': 10.56, 'Eksklusif': 14.3}

REGION_MAP = {
    # Timur
    'Sukolilo': 'Surabaya Timur', 'Rungkut': 'Surabaya Timur',
    'Mulyorejo': 'Surabaya Timur', 'Tambaksari': 'Surabaya Timur',
    'Tenggilis Mejoyo': 'Surabaya Timur', 'Gunung Anyar': 'Surabaya Timur',
    'Kenjeran': 'Surabaya Timur',
    # Barat (Asem Rowo = BARAT, bukan Selatan)
    'Dukuh Pakis': 'Surabaya Barat', 'Dukuhpakis': 'Surabaya Barat',
    'Lakarsantri': 'Surabaya Barat', 'Sambikerep': 'Surabaya Barat',
    'Suko Manunggal': 'Surabaya Barat', 'Sukomanunggal': 'Surabaya Barat',
    'Wiyung': 'Surabaya Barat', 'Tandes': 'Surabaya Barat',
    'Karangpilang': 'Surabaya Barat', 'Karang Pilang': 'Surabaya Barat',
    'Benowo': 'Surabaya Barat', 'Pakal': 'Surabaya Barat',
    'Asem Rowo': 'Surabaya Barat',
    # Pusat
    'Gubeng': 'Surabaya Pusat', 'Sawahan': 'Surabaya Pusat',
    'Simokerto': 'Surabaya Pusat', 'Tegalsari': 'Surabaya Pusat',
    'Genteng': 'Surabaya Pusat', 'Bubutan': 'Surabaya Pusat',
    'Pabean Cantikan': 'Surabaya Pusat', 'Semampir': 'Surabaya Pusat',
    'Krembangan': 'Surabaya Pusat', 'Bulak': 'Surabaya Pusat',
    # Selatan
    'Wonocolo': 'Surabaya Selatan', 'Wonokromo': 'Surabaya Selatan',
    'Gayungan': 'Surabaya Selatan', 'Jambangan': 'Surabaya Selatan',
    # Luar Surabaya
    'Gedangan': 'Sidoarjo',
    'Kebomas': 'Gresik',
}

# Normalisasi nama kecamatan untuk CSV (satukan varian penulisan).
KEC_CANON = {'Dukuhpakis': 'Dukuh Pakis', 'Sukomanunggal': 'Suko Manunggal',
             'Karang Pilang': 'Karangpilang'}


def norm_name(name):
    return re.sub(r'\s+', ' ', name.strip().lower())


def room_type(name):
    low = name.lower()
    if any(k in low for k in ('eksklusif', 'vvip', 'premium', 'vip')):
        return 'Eksklusif'
    if any(k in low for k in ('deluxe', 'executive', 'superior')):
        return 'Deluxe'
    return 'Standar'


def parse_raw(path):
    rows = []
    for line in open(path, encoding='utf-8'):
        line = line.strip()
        if not line or line.startswith('#'):
            continue
        parts = [p.strip() for p in line.split('|')]
        assert len(parts) == 7, f'format salah di {path}: {line}'
        name, kec, _tipe, price, ac, kmd, wifi = parts
        rows.append({
            'name': name, 'kecamatan': KEC_CANON.get(kec, kec),
            'price': int(price),
            'ac': 1 if ac == '1' else 0,
            'bathroom_inside': 1 if kmd == '1' else 0,
            'wifi': 1 if wifi == '1' else 0,
        })
    return rows


def main():
    with open(BASE, encoding='utf-8') as f:
        base_rows = list(csv.DictReader(f))
    seen = {norm_name(r['name']) for r in base_rows}
    print(f'basis 178-detail: {len(base_rows)} baris, {len(seen)} nama unik')
    assert len(seen) == len(base_rows), 'duplikat di file basis!'

    merged = list(base_rows)
    stats = {}
    for label, path in [('batch2 179-241', BATCH2), ('batch3 termurah', BATCH3)]:
        raw = parse_raw(path)
        kept, dropped = 0, 0
        for r in raw:
            if norm_name(r['name']) in seen:
                dropped += 1
                continue
            seen.add(norm_name(r['name']))
            region = REGION_MAP.get(r['kecamatan'])
            assert region, f"kecamatan tak terpetakan: {r['kecamatan']} ({r['name']})"
            rt = room_type(r['name'])
            merged.append({
                'name': r['name'], 'kecamatan': r['kecamatan'], 'region': region,
                'room_type': rt, 'price': r['price'], 'ac': r['ac'],
                'bathroom_inside': r['bathroom_inside'], 'wifi': r['wifi'],
                'parking': '', 'kitchen': '', 'laundry': '',
                'size_m2': MEDIAN_SIZE[rt], 'source': 'Mamikos',
                'scraped_at': '2026-11-29', 'size_source': 'estimated_median',
            })
            kept += 1
        stats[label] = (len(raw), kept, dropped)
        print(f'{label}: {len(raw)} baris mentah, {kept} baru, {dropped} duplikat dibuang')

    n = len(merged)
    out = f'data/mamikos-surabaya-{n}-2026-11-29.csv'
    fields = ['name', 'kecamatan', 'region', 'room_type', 'price', 'ac',
              'bathroom_inside', 'wifi', 'parking', 'kitchen', 'laundry',
              'size_m2', 'source', 'scraped_at', 'size_source']
    with open(out, 'w', encoding='utf-8', newline='') as f:
        w = csv.DictWriter(f, fieldnames=fields)
        w.writeheader()
        for r in merged:
            w.writerow({k: r.get(k, '') for k in fields})

    # Validasi akhir
    names = [norm_name(r['name']) for r in merged]
    assert len(names) == len(set(names)), 'duplikat lolos!'
    detail = sum(1 for r in merged if r['size_source'] == 'detail')
    print(f'TOTAL: {n} baris (ukuran detail: {detail}, estimasi median: {n - detail})')
    print(f'ditulis ke {out}')
    from collections import Counter
    print('per region:', dict(Counter(r['region'] for r in merged)))
    print('per tipe:', dict(Counter(r['room_type'] for r in merged)))
    print('rentang harga: Rp{:,} - Rp{:,}'.format(
        min(int(r['price']) for r in merged), max(int(r['price']) for r in merged)))


if __name__ == '__main__':
    main()
