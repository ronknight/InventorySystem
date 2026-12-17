"""Build the small demo CSVs from UCI Online Retail II (see docs/DEMO_DATA.md).

One-off step. Download online_retail_II.xlsx into data/raw/ (not committed), then:

    pip install openpyxl
    python tools/extract_online_retail.py data/raw/online_retail_II.xlsx app/Database/Seeds/data

Writes, into the output folder:
    products.csv     sku, name, price, units_sold      top 500 SKUs by 2011 sales
    orders.csv       invoice, invoice_date, country    2,000 invoices spread over 2011
    order_lines.csv  invoice, sku, qty, price          lines of those invoices (top-500 SKUs only)
    returns.csv      invoice, invoice_date, sku, qty, price   cancelled (C...) 2011 invoices, kept for later

The output is the same on every run (no randomness), so the committed CSVs can be rebuilt.
Data: Chen, D. (2012). Online Retail II. UCI ML Repository. https://doi.org/10.24432/C5CG6D (CC BY 4.0).
"""
import csv
import re
import sys
from collections import Counter, defaultdict
from pathlib import Path

import openpyxl

SHEET = "Year 2010-2011"
YEAR = 2011
TOP_SKUS = 500
MAX_INVOICES = 2000
# Real products have a 5-digit code, sometimes with a letter. This drops
# POST, M, D, DOT, BANK CHARGES, AMAZONFEE and the like.
PRODUCT_CODE = re.compile(r"^\d{5}[A-Z]{0,2}$")


def rows(path):
    wb = openpyxl.load_workbook(path, read_only=True)
    ws = wb[SHEET]
    it = ws.iter_rows(values_only=True)
    header = next(it)
    assert header[:8] == ("Invoice", "StockCode", "Description", "Quantity",
                          "InvoiceDate", "Price", "Customer ID", "Country"), header
    for invoice, code, desc, qty, when, price, _customer, country in it:
        if when is None or when.year != YEAR:
            continue
        code = str(code).strip().upper()
        if not PRODUCT_CODE.match(code):
            continue
        yield str(invoice).strip(), code, str(desc or "").strip(), int(qty or 0), when, float(price or 0), str(country or "")


def main(src, out_dir):
    out = Path(out_dir)
    out.mkdir(parents=True, exist_ok=True)

    sales = Counter()                      # sku -> revenue
    units = Counter()                      # sku -> units sold
    names = defaultdict(Counter)           # sku -> description counts
    latest = {}                            # sku -> (date, price)
    invoices = {}                          # invoice -> (date, country)
    lines = defaultdict(dict)              # invoice -> sku -> [qty, price]
    returns = []

    for invoice, sku, desc, qty, when, price, country in rows(src):
        if invoice.startswith("C"):
            returns.append((invoice, when, sku, abs(qty), price))
            continue
        if qty <= 0 or price <= 0:
            continue
        sales[sku] += qty * price
        units[sku] += qty
        if desc:
            names[sku][desc] += 1
        if sku not in latest or when >= latest[sku][0]:
            latest[sku] = (when, price)
        invoices.setdefault(invoice, (when, country))
        line = lines[invoice].setdefault(sku, [0, price])
        line[0] += qty

    top = [sku for sku, _ in sales.most_common(TOP_SKUS)]
    top_set = set(top)

    # Invoices that still have a line after keeping only the top SKUs,
    # sorted by date, then every n-th one so the year is evenly covered.
    eligible = sorted((inv for inv in invoices if top_set & lines[inv].keys()),
                      key=lambda inv: (invoices[inv][0], inv))
    step = max(1, len(eligible) / MAX_INVOICES)
    chosen = [eligible[int(i * step)] for i in range(min(MAX_INVOICES, len(eligible)))]

    with open(out / "products.csv", "w", newline="", encoding="utf-8") as f:
        w = csv.writer(f)
        w.writerow(["sku", "name", "price", "units_sold"])
        for sku in top:
            name = names[sku].most_common(1)[0][0].title() if names[sku] else sku
            w.writerow([sku, name, f"{latest[sku][1]:.2f}", units[sku]])

    with open(out / "orders.csv", "w", newline="", encoding="utf-8") as f, \
         open(out / "order_lines.csv", "w", newline="", encoding="utf-8") as g:
        wo, wl = csv.writer(f), csv.writer(g)
        wo.writerow(["invoice", "invoice_date", "country"])
        wl.writerow(["invoice", "sku", "qty", "price"])
        for inv in chosen:
            when, country = invoices[inv]
            wo.writerow([inv, when.strftime("%Y-%m-%d %H:%M"), country])
            for sku, (qty, price) in sorted(lines[inv].items()):
                if sku in top_set:
                    wl.writerow([inv, sku, qty, f"{price:.2f}"])

    with open(out / "returns.csv", "w", newline="", encoding="utf-8") as f:
        w = csv.writer(f)
        w.writerow(["invoice", "invoice_date", "sku", "qty", "price"])
        for inv, when, sku, qty, price in returns:
            if sku in top_set:
                w.writerow([inv, when.strftime("%Y-%m-%d %H:%M"), sku, qty, f"{price:.2f}"])

    print(f"{len(top)} products, {len(chosen)} orders, written to {out}")


if __name__ == "__main__":
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    main(sys.argv[1], sys.argv[2])
