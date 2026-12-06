import os
from PIL import Image, ImageDraw, ImageFont

ASSETS_DIR = os.path.dirname(os.path.abspath(__file__))
BRAND_DIR = os.path.join(ASSETS_DIR, 'brand')
os.makedirs(BRAND_DIR, exist_ok=True)

# Brand Color Constants
NAVY = (16, 29, 54)        # #101D36
NAVY_DARK = (10, 19, 36)   # #0A1324
GOLD = (215, 181, 109)     # #D7B56D
GOLD_DARK = (184, 150, 75) # #B8964B
WHITE = (255, 255, 255)
RED = (198, 40, 40)        # #C62828

print(f"Generating brand assets in {ASSETS_DIR} and {BRAND_DIR}...")

# -------------------------------------------------------------
# 1. Favicon (512x512) -> favicon.png, favicon.jpg, assets/favicon.png, assets/favicon.jpg
# -------------------------------------------------------------
def generate_favicon():
    size = (512, 512)
    img_rgba = Image.new('RGBA', size, (0, 0, 0, 0))
    draw = ImageDraw.Draw(img_rgba)
    
    # Rounded navy rectangle
    radius = 80
    draw.rounded_rectangle([(24, 24), (488, 488)], radius=radius, fill=NAVY)
    
    # Subtle inner gold border
    draw.rounded_rectangle([(24, 24), (488, 488)], radius=radius, outline=GOLD, width=6)
    
    # Draw geometric 'M' monogram in editorial gold
    # Points: Left stem down, left diagonal to center, right diagonal to center, right stem down
    p_left_top = (110, 140)
    p_left_bot = (110, 380)
    p_mid_bot = (256, 280)
    p_right_bot = (402, 380)
    p_right_top = (402, 140)
    
    # Thick letterform strokes
    draw.line([p_left_bot, p_left_top, p_mid_bot, p_right_top, p_right_bot], fill=GOLD, width=38, joint='curve')
    
    # Save PNG (transparent background)
    png_path = os.path.join(ASSETS_DIR, 'favicon.png')
    img_rgba.save(png_path, 'PNG', optimize=True)
    
    # Also save in root
    root_png = os.path.join(os.path.dirname(ASSETS_DIR), 'favicon.png')
    img_rgba.save(root_png, 'PNG', optimize=True)
    
    # Save standard favicon.ico with multi-resolution
    ico_path = os.path.join(os.path.dirname(ASSETS_DIR), 'favicon.ico')
    img_rgba.save(ico_path, format='ICO', sizes=[(16,16), (32,32), (48,48), (64,64), (128,128), (256,256)])
    
    # Save JPG with crisp solid navy background
    img_rgb = Image.new('RGB', size, NAVY_DARK)
    img_rgb.paste(img_rgba, (0, 0), img_rgba)
    jpg_path = os.path.join(ASSETS_DIR, 'favicon.jpg')
    img_rgb.save(jpg_path, 'JPEG', quality=95)
    
    # Also root favicon.jpg
    root_jpg = os.path.join(os.path.dirname(ASSETS_DIR), 'favicon.jpg')
    img_rgb.save(root_jpg, 'JPEG', quality=95)
    
    # Generate matching SVG
    svg_content = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
  <rect x="24" y="24" width="464" height="464" rx="80" fill="#101D36" stroke="#D7B56D" stroke-width="6"/>
  <path d="M110 380 L110 140 L256 280 L402 140 L402 380" fill="none" stroke="#D7B56D" stroke-width="38" stroke-linecap="round" stroke-linejoin="round"/>
</svg>'''
    with open(os.path.join(ASSETS_DIR, 'favicon.svg'), 'w', encoding='utf-8') as f:
        f.write(svg_content)
        
    print("[OK] Favicon generated (SVG, PNG, JPG, ICO)")

# -------------------------------------------------------------
# 2. Brand Icon (Square Monogram Mark 512x512)
# -------------------------------------------------------------
def generate_brand_icon():
    size = (512, 512)
    img_rgba = Image.new('RGBA', size, (0, 0, 0, 0))
    draw = ImageDraw.Draw(img_rgba)
    
    # Deep navy circle base
    draw.ellipse([(20, 20), (492, 492)], fill=NAVY)
    draw.ellipse([(20, 20), (492, 492)], outline=GOLD, width=8)
    draw.ellipse([(36, 36), (476, 476)], outline=GOLD_DARK, width=2)
    
    # Monogram 'DM' or 'M'
    p_left_bot = (130, 360)
    p_left_top = (130, 150)
    p_mid_bot = (256, 270)
    p_right_top = (382, 150)
    p_right_bot = (382, 360)
    draw.line([p_left_bot, p_left_top, p_mid_bot, p_right_top, p_right_bot], fill=GOLD, width=32, joint='curve')
    
    # Small star or emblem dot at top
    draw.ellipse([(246, 100), (266, 120)], fill=WHITE)
    
    # Save PNG
    png_path = os.path.join(BRAND_DIR, 'daily_monitor_icon.png')
    img_rgba.save(png_path, 'PNG', optimize=True)
    
    # Save JPG with clean white background
    img_rgb_white = Image.new('RGB', size, WHITE)
    img_rgb_white.paste(img_rgba, (0, 0), img_rgba)
    jpg_path = os.path.join(BRAND_DIR, 'daily_monitor_icon.jpg')
    img_rgb_white.save(jpg_path, 'JPEG', quality=95)
    
    # Save SVG
    svg_content = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
  <circle cx="256" cy="256" r="236" fill="#101D36" stroke="#D7B56D" stroke-width="8"/>
  <circle cx="256" cy="256" r="220" fill="none" stroke="#B8964B" stroke-width="2"/>
  <path d="M130 360 L130 150 L256 270 L382 150 L382 360" fill="none" stroke="#D7B56D" stroke-width="32" stroke-linecap="round" stroke-linejoin="round"/>
  <circle cx="256" cy="110" r="10" fill="#FFFFFF"/>
</svg>'''
    with open(os.path.join(BRAND_DIR, 'daily_monitor_icon.svg'), 'w', encoding='utf-8') as f:
        f.write(svg_content)
        
    print("[OK] Brand Icon generated (SVG, PNG, JPG)")

# -------------------------------------------------------------
# 3. Master Brand Logo (Horizontal Masthead Banner 1200x300)
# -------------------------------------------------------------
def generate_masthead_logo():
    width, height = 1200, 300
    
    # Version A: White / Transparent Surface
    img_rgba = Image.new('RGBA', (width, height), (0, 0, 0, 0))
    draw = ImageDraw.Draw(img_rgba)
    
    # Icon on the left
    icon_box = [(40, 40), (260, 260)]
    draw.rounded_rectangle(icon_box, radius=30, fill=NAVY)
    draw.rounded_rectangle(icon_box, radius=30, outline=GOLD, width=5)
    draw.line([(85, 215), (85, 95), (150, 160), (215, 95), (215, 215)], fill=GOLD, width=18, joint='curve')
    
    # Try finding an installed serif font or fall back to default
    try:
        font_title = ImageFont.truetype("georgia.ttf", 78)
        font_tagline = ImageFont.truetype("arial.ttf", 26)
    except:
        try:
            font_title = ImageFont.truetype("times.ttf", 78)
            font_tagline = ImageFont.truetype("calibri.ttf", 26)
        except:
            font_title = ImageFont.load_default()
            font_tagline = ImageFont.load_default()
            
    # Draw "THE DAILY MONITOR"
    draw.text((295, 75), "THE DAILY", fill=NAVY, font=font_title)
    # Calculate offset
    try:
        bbox = font_title.getbbox("THE DAILY ")
        offset_x = 295 + (bbox[2] - bbox[0])
    except:
        offset_x = 295 + 440
        
    draw.text((offset_x, 75), "MONITOR", fill=GOLD_DARK, font=font_title)
    
    # Gold rule under title
    draw.line([(295, 175), (1140, 175)], fill=GOLD, width=4)
    
    # Subtitle
    draw.text((300, 195), "THE WORLD, CLEARLY REPORTED.   •   DIGITAL JOURNALISM", fill=NAVY_DARK, font=font_tagline)
    
    # Save PNG
    png_path = os.path.join(BRAND_DIR, 'daily_monitor_logo.png')
    img_rgba.save(png_path, 'PNG', optimize=True)
    
    # Also save as assets/logo.png for primary site usage
    img_rgba.save(os.path.join(ASSETS_DIR, 'logo.png'), 'PNG', optimize=True)
    
    # Save JPG with crisp white background
    img_rgb_white = Image.new('RGB', (width, height), WHITE)
    img_rgb_white.paste(img_rgba, (0, 0), img_rgba)
    jpg_path = os.path.join(BRAND_DIR, 'daily_monitor_logo.jpg')
    img_rgb_white.save(jpg_path, 'JPEG', quality=95)
    
    # Generate corresponding SVG
    svg_content = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 300" width="1200" height="300">
  <rect x="40" y="40" width="220" height="220" rx="30" fill="#101D36" stroke="#D7B56D" stroke-width="5"/>
  <path d="M85 215 L85 95 L150 160 L215 95 L215 215" fill="none" stroke="#D7B56D" stroke-width="18" stroke-linecap="round" stroke-linejoin="round"/>
  <text x="295" y="150" font-family="'Playfair Display', Georgia, serif" font-size="78" font-weight="900" fill="#101D36">THE DAILY <tspan fill="#B8964B">MONITOR</tspan></text>
  <line x1="295" y1="175" x2="1140" y2="175" stroke="#D7B56D" stroke-width="4"/>
  <text x="300" y="215" font-family="'Inter', Arial, sans-serif" font-size="22" font-weight="600" letter-spacing="0.15em" fill="#687180">THE WORLD, CLEARLY REPORTED.  •  DIGITAL JOURNALISM</text>
</svg>'''
    with open(os.path.join(BRAND_DIR, 'daily_monitor_logo.svg'), 'w', encoding='utf-8') as f:
        f.write(svg_content)
        
    print("[OK] Masthead Logo generated (SVG, PNG, JPG)")

# -------------------------------------------------------------
# 4. OpenGraph Social Share Card (1200x630)
# -------------------------------------------------------------
def generate_opengraph_card():
    width, height = 1200, 630
    img = Image.new('RGB', (width, height), NAVY_DARK)
    draw = ImageDraw.Draw(img)
    
    # Decorative gold frame
    draw.rectangle([(25, 25), (1175, 605)], outline=GOLD, width=4)
    draw.rectangle([(35, 35), (1165, 595)], outline=NAVY, width=2)
    
    # Brand Top Badge
    draw.rectangle([(80, 75), (280, 115)], fill=GOLD)
    
    try:
        font_badge = ImageFont.truetype("arial.ttf", 20)
        font_large = ImageFont.truetype("georgia.ttf", 64)
        font_sub = ImageFont.truetype("arial.ttf", 28)
        font_meta = ImageFont.truetype("arial.ttf", 22)
    except:
        font_badge = font_large = font_sub = font_meta = ImageFont.load_default()
        
    draw.text((95, 83), "DIGITAL NEWSPAPER", fill=NAVY_DARK, font=font_badge)
    
    # Main Headline
    draw.text((80, 160), "The Daily Monitor", fill=WHITE, font=font_large)
    draw.line([(80, 250), (600, 250)], fill=GOLD, width=4)
    
    # Tagline
    draw.text((80, 280), "The World, Clearly Reported.", fill=GOLD, font=font_sub)
    draw.text((80, 340), "Local, national, African and international journalism with fearless,\nverified, and independent reporting.", fill=(185, 196, 212), font=font_meta)
    
    # Monogram icon right side
    center_x, center_y = 960, 315
    radius = 140
    draw.ellipse([(center_x - radius, center_y - radius), (center_x + radius, center_y + radius)], fill=NAVY, outline=GOLD, width=6)
    draw.line([(center_x - 70, center_y + 70), (center_x - 70, center_y - 60), (center_x, center_y + 10), (center_x + 70, center_y - 60), (center_x + 70, center_y + 70)], fill=GOLD, width=18, joint='curve')
    
    # Bottom URL
    draw.text((80, 530), "thedailymonitor.com.ng", fill=WHITE, font=font_meta)
    
    # Save JPG
    jpg_path = os.path.join(BRAND_DIR, 'daily_monitor_og.jpg')
    img.save(jpg_path, 'JPEG', quality=95)
    
    # Save PNG
    png_path = os.path.join(BRAND_DIR, 'daily_monitor_og.png')
    img.save(png_path, 'PNG', optimize=True)
    
    # Save SVG
    svg_content = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 630" width="1200" height="630">
  <rect width="1200" height="630" fill="#0A1324"/>
  <rect x="25" y="25" width="1150" height="580" fill="none" stroke="#D7B56D" stroke-width="4"/>
  <rect x="80" y="75" width="200" height="40" fill="#D7B56D"/>
  <text x="95" y="102" font-family="'Inter', sans-serif" font-size="18" font-weight="800" fill="#0A1324" letter-spacing="0.05em">DIGITAL NEWSPAPER</text>
  <text x="80" y="220" font-family="'Playfair Display', Georgia, serif" font-size="64" font-weight="900" fill="#FFFFFF">The Daily Monitor</text>
  <line x1="80" y1="250" x2="600" y2="250" stroke="#D7B56D" stroke-width="4"/>
  <text x="80" y="305" font-family="'Inter', sans-serif" font-size="28" font-weight="700" fill="#D7B56D">The World, Clearly Reported.</text>
  <text x="80" y="360" font-family="'Inter', sans-serif" font-size="22" fill="#B9C4D4">Local, national, African and international journalism with fearless,</text>
  <text x="80" y="395" font-family="'Inter', sans-serif" font-size="22" fill="#B9C4D4">verified, and independent reporting.</text>
  <circle cx="960" cy="315" r="140" fill="#101D36" stroke="#D7B56D" stroke-width="6"/>
  <path d="M890 385 L890 255 L960 325 L1030 255 L1030 385" fill="none" stroke="#D7B56D" stroke-width="18" stroke-linecap="round" stroke-linejoin="round"/>
  <text x="80" y="550" font-family="'Inter', sans-serif" font-size="22" font-weight="700" fill="#FFFFFF">thedailymonitor.com.ng</text>
</svg>'''
    with open(os.path.join(BRAND_DIR, 'daily_monitor_og.svg'), 'w', encoding='utf-8') as f:
        f.write(svg_content)
        
    print("[OK] OpenGraph Social Card generated (SVG, PNG, JPG)")

if __name__ == '__main__':
    generate_favicon()
    generate_brand_icon()
    generate_masthead_logo()
    generate_opengraph_card()
    print("All UI brand formats generated successfully!")
