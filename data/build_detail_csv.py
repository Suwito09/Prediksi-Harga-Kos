"""Build data/mamikos-surabaya-178-detail-2026-11-29.csv from the 178-row CSV
plus 40 detail-page rows (size, parking, kitchen, laundry) supplied by the
parent agent. Remaining 138 rows get size = median per room_type computed
from the 40 detail rows, marked size_source=estimated_median."""
import csv, statistics, sys

DETAIL = {
    "Kost Habibie Ploso Tipe A": (10.54, 1, 1, 0),
    "Kost Zahra Co Living UPN Tipe A": (10.56, 1, 1, 0),
    "Kost Zahra Co Living UPN Tipe B": (10.56, 1, 1, 0),
    "Kost Bu Hen UPN Tipe A": (10.8, 1, 1, 1),
    "Kost Asri Tipe B": (9.28, 1, 1, 0),
    "Kost Raya Mulyosari ITS Tipe A": (7.54, 1, 1, 0),
    "Kost Surya Tipe B": (9.6, 1, 1, 0),
    "Kost Casa Hue Tipe A": (9.6, 1, 1, 0),
    "Kost Asri Tipe A": (14.85, 1, 1, 0),
    "Kost Nexa ITS Tipe C": (8.28, 1, 1, 1),
    "Kost Asri Tipe C": (8.1, 1, 1, 0),
    "Kost Calvebre House Pakuwon Mall Tipe A": (11.2, 1, 1, 1),
    "Kost Legno Tipe D": (6.72, 1, 1, 0),
    "Kost Calvebre House Pakuwon Mall Tipe B": (9.0, 1, 1, 1),
    "Kost Nexa ITS Tipe A": (10.08, 1, 1, 1),
    "Kost Berkah Wonorejo Tipe A": (8.51, 1, 1, 0),
    "Kost Surya Tipe A": (10.92, 1, 1, 0),
    "Kost Legno Tipe A": (11.1, 1, 1, 0),
    "Kost Bu Hen UPN Tipe B": (7.25, 1, 1, 1),
    "Kost Surya Tipe C": (9.46, 1, 1, 0),
    "Kost Nexa ITS Tipe B": (9.0, 1, 1, 1),
    "Kost Legno Tipe B": (6.72, 1, 1, 0),
    "Kost Surya Tipe D": (13.5, 1, 1, 0),
    "Kost Kirana House UNTAG Tipe B": (8.1, 1, 1, 1),
    "Kost Kirana House UNTAG Tipe A": (9.6, 1, 1, 1),
    "Kost Legno Tipe E": (7.0, 1, 1, 0),
    "Kost Newtonhill Tipe C": (8.4, 1, 1, 1),
    "Kost Griya Tydif UWKS Tipe A": (13.68, 1, 1, 1),
    "Kost Legno Tipe C": (9.0, 1, 1, 0),
    "Kost Ciputra Tipe B": (12.6, 1, 1, 0),
    "Kost Griya Tydif UWKS Tipe B": (11.52, 1, 1, 1),
    "Kost Marviano Mulyosari Tipe A": (12.0, 1, 1, 1),
    "Kost Newtonhill Tipe A": (17.86, 1, 1, 1),
    "Kost Newtonhill Tipe B": (9.0, 1, 1, 1),
    "Kost Newtonhill Tipe D": (9.0, 1, 1, 1),
    "Kost Berkah Wonorejo Tipe B": (6.48, 1, 1, 0),
    "Kost Newtonhill Tipe E": (8.8, 1, 1, 1),
    "Kost Ciputra Tipe A": (16.0, 1, 1, 0),
    "Kost Klampis Aji II Tipe B": (16.0, 1, 1, 0),
    "Kost Klampis Aji II Tipe C": (16.0, 1, 1, 0),
}

SRC = "data/mamikos-surabaya-178-2026-11-29.csv"
DST = "data/mamikos-surabaya-178-detail-2026-11-29.csv"

with open(SRC, newline="", encoding="utf-8") as f:
    reader = csv.DictReader(f)
    rows = list(reader)
    fields = reader.fieldnames

assert len(rows) == 178, f"expected 178 rows, got {len(rows)}"
names = {r["name"] for r in rows}
missing = [n for n in DETAIL if n not in names]
assert not missing, f"detail names not in CSV: {missing}"

# Median size per room_type from the 40 detail rows.
by_type = {}
for name, (size, *_rest) in DETAIL.items():
    tipe = next(r["room_type"] for r in rows if r["name"] == name)
    by_type.setdefault(tipe, []).append(size)
medians = {t: statistics.median(v) for t, v in by_type.items()}
print("Detail rows per room_type:", {t: len(v) for t, v in by_type.items()})
print("Median size per room_type:", medians)
print("Overall median of 40 detail sizes:", statistics.median([s for s, *_ in DETAIL.values()]))

n_detail = n_est = 0
for r in rows:
    name = r["name"]
    if name in DETAIL:
        size, park, kitch, laund = DETAIL[name]
        r["size_m2"] = f"{size:.2f}".rstrip("0").rstrip(".") if "." in f"{size:.2f}" else str(size)
        r["parking"] = str(park)
        r["kitchen"] = str(kitch)
        r["laundry"] = str(laund)
        r["size_source"] = "detail"
        n_detail += 1
    else:
        tipe = r["room_type"]
        r["size_m2"] = f"{medians[tipe]:.2f}".rstrip("0").rstrip(".") if "." in f"{medians[tipe]:.2f}" else str(medians[tipe])
        # parking/kitchen/laundry stay as-is (empty = unknown)
        r["size_source"] = "estimated_median"
        n_est += 1

assert n_detail == 40 and n_est == 138, (n_detail, n_est)
# No duplicates by name.
assert len({r["name"] for r in rows}) == 178

out_fields = fields + ["size_source"]
with open(DST, "w", newline="", encoding="utf-8") as f:
    w = csv.DictWriter(f, fieldnames=out_fields)
    w.writeheader()
    w.writerows(rows)
print(f"Wrote {DST}: {n_detail} detail + {n_est} estimated_median")
