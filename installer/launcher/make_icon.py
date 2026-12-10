"""Generate the Windows icon used by the installer and launcher."""
from pathlib import Path

from PIL import Image, ImageDraw

HERE = Path(__file__).resolve().parent
OUT = HERE / "app.ico"

SIZE = 512
img = Image.new("RGBA", (SIZE, SIZE), (0, 0, 0, 0))
draw = ImageDraw.Draw(img)

# Rounded green gradient background.
gradient = Image.new("RGB", (SIZE, SIZE))
gdraw = ImageDraw.Draw(gradient)
for y in range(SIZE):
    t = y / (SIZE - 1)
    r = int(20 + (22 - 20) * t)
    g = int(83 + (163 - 83) * t)
    b = int(45 + (74 - 45) * t)
    gdraw.line([(0, y), (SIZE, y)], fill=(r, g, b))

mask = Image.new("L", (SIZE, SIZE), 0)
ImageDraw.Draw(mask).rounded_rectangle([8, 8, SIZE - 8, SIZE - 8], radius=104, fill=255)
img.paste(gradient, (0, 0), mask)
draw = ImageDraw.Draw(img)

white = (255, 255, 255, 255)
soft = (255, 255, 255, 205)
tea = (20, 83, 45, 255)

# Saucer.
draw.ellipse([96, 352, 416, 424], fill=white)
draw.ellipse([128, 362, 384, 404], fill=tea)

# Cup body (rounded bottom).
draw.rounded_rectangle([140, 196, 348, 366], radius=58, fill=white)
draw.rectangle([140, 196, 348, 250], fill=white)

# Handle.
draw.arc([318, 226, 438, 346], start=-90, end=90, fill=white, width=30)
draw.arc([334, 242, 414, 330], start=-90, end=90, fill=(20, 83, 45, 0), width=14)

# Tea surface.
draw.ellipse([150, 188, 338, 244], fill=white)
draw.ellipse([166, 198, 322, 234], fill=(134, 239, 172, 255))
draw.ellipse([196, 206, 292, 226], fill=(22, 101, 52, 255))

# Steam.
draw.arc([196, 96, 262, 190], start=200, end=340, fill=soft, width=13)
draw.arc([256, 82, 322, 182], start=200, end=340, fill=soft, width=13)
draw.arc([316, 104, 372, 188], start=200, end=340, fill=soft, width=13)

# Leaf on the cup.
draw.ellipse([214, 282, 286, 336], fill=(22, 163, 74, 255))
draw.line([(250, 330), (250, 296)], fill=(240, 253, 244, 255), width=7)

sizes = [(16, 16), (24, 24), (32, 32), (48, 48), (64, 64), (128, 128), (256, 256)]
img.save(OUT, format="ICO", sizes=sizes)
print(f"wrote {OUT}")
