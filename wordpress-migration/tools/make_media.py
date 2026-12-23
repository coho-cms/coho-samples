#!/usr/bin/env python3
# /// script
# requires-python = ">=3.11"
# dependencies = ["pillow==12.0.0"]
# ///
"""
Draws the firm's media into fixture/media: plain line drawings, a few PDFs, and the Word and
zip files Coho does not store. Every file is made here, so none needs a license from anyone.
The results are committed; run this only to change one.

    uv run tools/make_media.py
"""

from __future__ import annotations

import io
import math
import zipfile
from pathlib import Path

from PIL import Image, ImageDraw

OUT = Path(__file__).resolve().parent.parent / "fixture" / "media"
W, H = 1200, 800
PAPER, INK, ACCENT, FAINT = "#f4f1ea", "#22303c", "#b4532a", "#c9d2d8"
FIXED = (2026, 1, 1, 0, 0, 0)


def sheet(size=(W, H), paper=PAPER):
    image = Image.new("RGB", size, paper)
    draw = ImageDraw.Draw(image)
    for x in range(0, size[0], 40):
        draw.line([(x, 0), (x, size[1])], fill="#e8e4da")
    for y in range(0, size[1], 40):
        draw.line([(0, y), (size[0], y)], fill="#e8e4da")
    return image, draw


def junction(d):
    d.rectangle([0, 340, W, 460], fill=FAINT, outline=INK, width=4)
    d.rectangle([540, 0, 660, H], fill=FAINT, outline=INK, width=4)
    d.rectangle([544, 344, 656, 456], fill=FAINT)
    for x in list(range(20, 520, 80)) + list(range(690, W, 80)):
        d.line([(x, 400), (x + 40, 400)], fill="white", width=6)
    d.line([(530, 344), (530, 400)], fill=ACCENT, width=10)
    d.line([(670, 400), (670, 456)], fill=ACCENT, width=10)


def gully(d):
    d.rectangle([0, 260, W, 330], fill=FAINT, outline=INK, width=4)
    d.rectangle([480, 250, 720, 275], fill=INK)
    for x in range(495, 715, 30):
        d.rectangle([x, 253, x + 12, 272], fill=PAPER)
    d.rectangle([500, 330, 700, 700], outline=INK, width=8)
    d.rectangle([508, 560, 692, 692], fill="#9db4c0")
    d.line([(700, 470), (1000, 510)], fill=INK, width=10)
    d.line([(700, 540), (1000, 580)], fill=INK, width=10)


def pipe(d):
    for i in range(4):
        x = 90 + i * 260
        d.rectangle([x, 330, x + 230, 470], outline=INK, width=6, fill="#d9b9a3")
        d.rectangle([x + 230, 310, x + 262, 490], outline=INK, width=6, fill=ACCENT)
    d.line([(640, 330), (610, 390), (655, 420), (620, 470)], fill=INK, width=5)


def wall(d):
    d.polygon([(420, 160), (520, 160), (600, 680), (420, 680)], fill=FAINT, outline=INK, width=6)
    d.polygon([(0, 220), (420, 180), (420, 680), (0, 680)], fill="#cbb79c", outline=INK, width=4)
    d.line([(0, 680), (W, 680)], fill=INK, width=6)
    for y in range(260, 660, 80):
        d.line([(190, y), (410, y)], fill=ACCENT, width=5)
        d.polygon([(410, y), (385, y - 12), (385, y + 12)], fill=ACCENT)


def frost(d):
    top = [(x, 330 - int(70 * math.exp(-((x - 600) / 170) ** 2))) for x in range(0, W + 1, 10)]
    d.polygon(top + [(W, 430), (0, 430)], fill=INK)
    d.rectangle([0, 430, W, 640], fill="#cbb79c", outline=INK, width=3)
    for i in range(5):
        d.ellipse([470 - i * 8, 445 + i * 34, 730 + i * 8, 463 + i * 34], fill="#dfeaf0", outline=INK, width=2)


def cabinet(d):
    d.rectangle([420, 180, 780, 660], fill=FAINT, outline=INK, width=8)
    d.line([(600, 180), (600, 660)], fill=INK, width=5)
    d.rectangle([380, 660, 820, 710], fill=INK)
    for i, color in enumerate([ACCENT, "#d8a33c", "#5a8f5e"]):
        d.ellipse([470, 230 + i * 90, 530, 290 + i * 90], fill=color, outline=INK, width=4)
    d.arc([200, 90, 460, 330], 180, 300, fill=INK, width=6)


def tally(d):
    for row in range(3):
        for group in range(4):
            x, y = 130 + group * 250, 130 + row * 190
            for i in range(4):
                d.line([(x + i * 36, y), (x + i * 36 - 6, y + 120)], fill=INK, width=8)
            d.line([(x - 24, y + 95), (x + 130, y + 25)], fill=ACCENT, width=8)


def lock(d):
    d.rectangle([0, 200, 480, 700], fill="#9db4c0", outline=INK, width=4)
    d.rectangle([720, 450, W, 700], fill="#9db4c0", outline=INK, width=4)
    d.polygon([(480, 150), (600, 210), (600, 720), (480, 700)], fill="#8a6f55", outline=INK, width=6)
    d.polygon([(720, 150), (600, 210), (600, 720), (720, 700)], fill="#a3866a", outline=INK, width=6)


def footbridge(d):
    d.arc([160, 260, 1040, 1000], 200, 340, fill=INK, width=14)
    d.line([(80, 390), (W - 80, 390)], fill=INK, width=12)
    d.line([(80, 310), (W - 80, 310)], fill=ACCENT, width=6)
    for x in range(90, W - 80, 60):
        d.line([(x, 310), (x, 390)], fill=INK, width=4)


def outfall(d):
    d.rectangle([0, 140, 520, 640], fill=FAINT, outline=INK, width=5)
    d.ellipse([200, 260, 420, 480], fill=INK)
    d.ellipse([222, 282, 398, 458], fill="#53707f")
    d.polygon([(240, 440), (380, 440), (620, 700), (300, 700)], fill="#9db4c0")
    d.rectangle([0, 690, W, H], fill="#9db4c0")


def van(d):
    d.polygon([(220, 300), (760, 300), (900, 430), (980, 450), (980, 600), (220, 600)], fill="white", outline=INK, width=7)
    d.polygon([(770, 330), (870, 430), (770, 430)], fill="#9db4c0", outline=INK, width=4)
    d.rectangle([220, 480, 980, 515], fill=ACCENT)
    for x in (340, 820):
        d.ellipse([x - 70, 540, x + 70, 680], fill=INK)
        d.ellipse([x - 28, 582, x + 28, 638], fill=PAPER)


def building(floors, bays):
    def draw(d):
        left, right = 260, 940
        top = 700 - floors * 110
        d.rectangle([left, top, right, 700], fill=FAINT, outline=INK, width=7)
        bay = (right - left) / bays
        for floor in range(floors):
            for i in range(bays):
                x, y = left + i * bay + bay * 0.25, top + floor * 110 + 25
                d.rectangle([x, y, x + bay * 0.5, y + 60], fill="#9db4c0", outline=INK, width=3)
        d.rectangle([560, 620, 640, 700], fill=ACCENT, outline=INK, width=4)
        d.line([(0, 700), (W, 700)], fill=INK, width=6)
    return draw


def portrait(color):
    def draw(d):
        d.ellipse([190, 110, 410, 350], fill=color, outline=INK, width=6)
        d.pieslice([80, 370, 520, 850], 180, 360, fill=INK)
    return draw


def icon(kind):
    def draw(d):
        if kind == "traffic":
            d.ellipse([30, 30, 226, 226], outline=ACCENT, width=18)
            d.ellipse([98, 98, 158, 158], fill=ACCENT)
        elif kind == "drainage":
            d.polygon([(128, 24), (200, 150), (56, 150)], fill="#53707f")
            d.ellipse([54, 90, 202, 232], fill="#53707f")
        else:
            d.rectangle([24, 90, 232, 118], fill=INK)
            for x in (50, 116, 182):
                d.rectangle([x, 118, x + 24, 226], fill=INK)
    return draw


def pdf(lines: list[str]) -> bytes:
    """One page of Helvetica, written by hand so the bytes never change."""
    text = "BT /F1 16 Tf 60 760 Td 24 TL " + " ".join(f"({line}) Tj T*" for line in lines) + " ET"
    objects = [
        "<< /Type /Catalog /Pages 2 0 R >>",
        "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>",
        f"<< /Length {len(text)} >>\nstream\n{text}\nendstream",
        "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
    ]
    out, offsets = "%PDF-1.4\n", []
    for number, body in enumerate(objects, 1):
        offsets.append(len(out))
        out += f"{number} 0 obj\n{body}\nendobj\n"
    start = len(out)
    out += f"xref\n0 {len(objects) + 1}\n0000000000 65535 f \n"
    out += "".join(f"{offset:010d} 00000 n \n" for offset in offsets)
    out += f"trailer\n<< /Size {len(objects) + 1} /Root 1 0 R >>\nstartxref\n{start}\n%%EOF\n"
    return out.encode("ascii")


def packed(files: dict[str, str]) -> bytes:
    buffer = io.BytesIO()
    with zipfile.ZipFile(buffer, "w", zipfile.ZIP_DEFLATED) as archive:
        for name, text in files.items():
            archive.writestr(zipfile.ZipInfo(name, FIXED), text)
    return buffer.getvalue()


def docx(paragraphs: list[str]) -> bytes:
    body = "".join(f"<w:p><w:r><w:t>{p}</w:t></w:r></w:p>" for p in paragraphs)
    return packed({
        "[Content_Types].xml": '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>',
        "_rels/.rels": '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>',
        "word/document.xml": f'<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>{body}</w:body></w:document>',
    })


DRAWINGS = {
    "junction-sketch.jpg": junction, "gully-pot.jpg": gully, "clay-pipe.jpg": pipe,
    "retaining-wall.jpg": wall, "frost-heave.jpg": frost, "signal-cabinet.jpg": cabinet,
    "tally-sheet.jpg": tally, "lock-gates.jpg": lock, "footbridge.jpg": footbridge,
    "outfall.jpg": outfall, "survey-van.jpg": van, "head-office.jpg": building(3, 5),
    "leipzig-office.jpg": building(5, 4), "lost-photo.jpg": wall,
}
PORTRAITS = {"priya-shah.jpg": "#b98a6a", "tom-okafor.jpg": "#7d5a45", "anja-vogt.jpg": "#d9b9a3", "ines-moreau.jpg": "#c79f83"}
FILES = {
    "site-plan-elm-street.pdf": pdf(["Spall & Ravel Associates", "Site plan: Elm Street", "Drawing SR-1703-01, March 2017"]),
    "site-plan-mill-lane.pdf": pdf(["Spall & Ravel Associates", "Site plan: Mill Lane car park", "Drawing SR-1709-01, September 2017"]),
    "capability-statement.pdf": pdf(["Spall & Ravel Associates", "Capability statement", "Junctions, drains, and small structures."]),
    "tender-notes.pdf": pdf(["Spall & Ravel Associates", "Tender notes. Not for circulation."]),
    "fee-proposal-template.docx": docx(["Fee proposal", "Scope:", "Exclusions:", "Fee:"]),
    "site-induction.docx": docx(["Site induction", "Sign in. Boots, hat, and vest on before the gate."]),
    "drawing-pack.zip": packed({"SR-1709-01.txt": "Mill Lane car park, sheet 1\n", "SR-1709-02.txt": "Mill Lane car park, sheet 2\n"}),
    "survey-data.zip": packed({"elm-street-levels.csv": "chainage,level\n0,101.20\n20,101.05\n40,100.91\n"}),
}


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)
    for name, scene in DRAWINGS.items():
        image, draw = sheet()
        scene(draw)
        image.save(OUT / name, quality=80)
    for name, color in PORTRAITS.items():
        image, draw = sheet((600, 600))
        portrait(color)(draw)
        image.save(OUT / name, quality=80)
    for kind in ("traffic", "drainage", "structures"):
        image = Image.new("RGBA", (256, 256), (0, 0, 0, 0))
        icon(kind)(ImageDraw.Draw(image))
        image.save(OUT / f"sector-{kind}.png")
    for name, body in FILES.items():
        (OUT / name).write_bytes(body)
    print(f"{len(list(OUT.iterdir()))} files in {OUT}")


if __name__ == "__main__":
    main()
