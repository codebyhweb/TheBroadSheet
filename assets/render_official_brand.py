import os
import math
from PIL import Image, ImageDraw, ImageFont

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
BRAND_DIR = os.path.join(BASE_DIR, 'brand')
os.makedirs(BRAND_DIR, exist_ok=True)

# Color definitions
NAVY = (16, 29, 54)        # #101D36
BLACK = (10, 10, 10)       # #0A0A0A
WHITE = (255, 255, 255)
GOLD = (168, 130, 47)      # #A8822F / #D7B56D
GOLD_LIGHT = (215, 181, 109) # #D7B56D

def draw_official_symbol(size=512, stroke_color=NAVY, horizon_color=GOLD, bg_color=None):
    """
    Renders the official Daily Monitor rising-sun horizon mark:
    viewBox: 0 0 64 64
    circle: cx=32, cy=32, r=22, stroke-width=4.5
    sun dome: M17 31A15 15 0 0 1 47 31Z
    horizon line: rect x=2 y=33 w=60 h=3.5
    """
    scale = size / 64.0
    
    img = Image.new('RGBA', (size, size), bg_color if bg_color else (0, 0, 0, 0))
    draw = ImageDraw.Draw(img)
    
    # Scale coordinates
    cx, cy = 32 * scale, 32 * scale
    r = 22 * scale
    sw = 4.5 * scale
    
    # 1. Circle outline
    draw.ellipse([(cx - r, cy - r), (cx + r, cy + r)], outline=stroke_color, width=int(round(sw)))
    
    # 2. Sun dome: upper half-circle chord
    sun_r = 15 * scale
    sun_cy = 31 * scale
    # Draw arc/pie or chord
    draw.pieslice([(cx - sun_r, sun_cy - sun_r), (cx + sun_r, sun_cy + sun_r)], start=180, end=360, fill=stroke_color)
    
    # 3. Horizon bar: rect x=2, y=33, w=60, h=3.5
    x1 = 2 * scale
    y1 = 33 * scale
    x2 = 62 * scale
    y2 = (33 + 3.5) * scale
    draw.rectangle([(x1, y1), (x2, y2)], fill=horizon_color)
    
    return img

def draw_horizontal_logo(width=1120, height=128, text_color=NAVY, stroke_color=NAVY, horizon_color=GOLD, bg_color=None):
    scale = height / 64.0
    img = Image.new('RGBA', (width, height), bg_color if bg_color else (0, 0, 0, 0))
    draw = ImageDraw.Draw(img)
    
    # Draw symbol on left
    sym_size = int(round(64 * scale))
    sym_img = draw_official_symbol(size=sym_size, stroke_color=stroke_color, horizon_color=horizon_color, bg_color=None)
    img.paste(sym_img, (0, 0), sym_img)
    
    # Typography: "THE DAILY MONITOR"
    # font-size: 40 at 64px height -> 40 * scale
    font_size = int(round(40 * scale))
    try:
        font = ImageFont.truetype("georgia.ttf", font_size)
    except:
        try:
            font = ImageFont.truetype("times.ttf", font_size)
        except:
            font = ImageFont.load_default()
            
    text_x = int(round(80 * scale))
    text_y = int(round(12 * scale))
    draw.text((text_x, text_y), "THE DAILY MONITOR", fill=text_color, font=font)
    
    return img

# 1. Render all Symbol variants
symbols = [
    ('tdm-symbol-navy', NAVY, GOLD, None, (255, 255, 255)),
    ('tdm-symbol-black', BLACK, GOLD, None, (255, 255, 255)),
    ('tdm-symbol-reverse', WHITE, GOLD_LIGHT, NAVY, NAVY),
    ('tdm-symbol-white', WHITE, GOLD_LIGHT, NAVY, NAVY),
    ('tdm-symbol-small', NAVY, GOLD, None, (255, 255, 255)),
]

for name, s_color, h_color, transparent_bg, jpg_bg in symbols:
    img_rgba = draw_official_symbol(size=512, stroke_color=s_color, horizon_color=h_color, bg_color=transparent_bg)
    png_path = os.path.join(BRAND_DIR, f"{name}.png")
    img_rgba.save(png_path, 'PNG', optimize=True)
    
    # JPG
    img_rgb = Image.new('RGB', (512, 512), jpg_bg)
    img_rgb.paste(img_rgba, (0, 0), img_rgba)
    jpg_path = os.path.join(BRAND_DIR, f"{name}.jpg")
    img_rgb.save(jpg_path, 'JPEG', quality=95)
    print(f"[OK] Generated {name}.png and {name}.jpg")

# 2. Render all Horizontal Logo variants
logos = [
    ('tdm-logo-horizontal-navy', NAVY, NAVY, GOLD, None, (255, 255, 255)),
    ('tdm-logo-horizontal-black', BLACK, BLACK, GOLD, None, (255, 255, 255)),
    ('tdm-logo-horizontal-reverse', WHITE, WHITE, GOLD_LIGHT, NAVY, NAVY),
]

for name, t_color, s_color, h_color, transparent_bg, jpg_bg in logos:
    img_rgba = draw_horizontal_logo(width=1120, height=128, text_color=t_color, stroke_color=s_color, horizon_color=h_color, bg_color=transparent_bg)
    png_path = os.path.join(BRAND_DIR, f"{name}.png")
    img_rgba.save(png_path, 'PNG', optimize=True)
    
    # JPG
    img_rgb = Image.new('RGB', (1120, 128), jpg_bg)
    img_rgb.paste(img_rgba, (0, 0), img_rgba)
    jpg_path = os.path.join(BRAND_DIR, f"{name}.jpg")
    img_rgb.save(jpg_path, 'JPEG', quality=95)
    print(f"[OK] Generated {name}.png and {name}.jpg")

# Clean any temporary stray files
for root, _, files in os.walk(BASE_DIR):
    for f in files:
        if f.startswith('_temp_') or f.startswith('_shot_'):
            try: os.remove(os.path.join(root, f))
            except: pass

print("All official brand SVGs successfully rendered to high-resolution PNG and JPG!")
