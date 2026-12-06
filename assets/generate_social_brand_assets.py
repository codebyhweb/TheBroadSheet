import os
import math
from PIL import Image, ImageDraw, ImageFont

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
SOCIAL_DIR = os.path.join(BASE_DIR, 'brand', 'social')
os.makedirs(SOCIAL_DIR, exist_ok=True)

# -------------------------------------------------------------------------
# Brand Color Tokens
# -------------------------------------------------------------------------
NAVY_PRIMARY = (16, 29, 54)        # #101D36 (Signature Navy)
NAVY_DEEP    = (10, 19, 36)        # #0A1324 (Deep Background Navy)
NAVY_LIGHT   = (26, 46, 84)        # #1A2E54 (Subtle Elevated Navy)
GOLD         = (215, 181, 109)     # #D7B56D (Editorial Gold)
GOLD_DARK    = (168, 130, 47)      # #A8822F (Deep Gold)
GOLD_LIGHT   = (244, 234, 210)     # #F4EAD2 (Champagne Gold)
WHITE        = (255, 255, 255)
OFF_WHITE    = (245, 246, 248)     # #F5F6F8
CHARCOAL     = (32, 38, 49)        # #202631
MUTED_BLUE   = (169, 181, 200)     # #A9B5C8
RED_BREAKING = (198, 40, 40)       # #C62828

print(f"Creating full Social Media Brand Kit in {SOCIAL_DIR}...")

def get_fonts(serif_size, sans_size, bold_sans_size=None):
    """Safely retrieves serif and sans-serif fonts cross-platform."""
    bold_size = bold_sans_size or sans_size
    try:
        f_serif = ImageFont.truetype("georgia.ttf", serif_size)
    except:
        try:
            f_serif = ImageFont.truetype("times.ttf", serif_size)
        except:
            f_serif = ImageFont.load_default()
            
    try:
        f_sans = ImageFont.truetype("arial.ttf", sans_size)
        f_sans_bold = ImageFont.truetype("arialbd.ttf", bold_size)
    except:
        f_sans = ImageFont.load_default()
        f_sans_bold = ImageFont.load_default()
        
    return f_serif, f_sans, f_sans_bold

def draw_official_rising_sun(draw, cx, cy, radius, stroke_color=WHITE, horizon_color=GOLD):
    """Draws the official Daily Monitor rising sun over horizon symbol."""
    sw = max(2, int(round(radius * 0.20)))
    draw.ellipse([(cx - radius, cy - radius), (cx + radius, cy + radius)], outline=stroke_color, width=sw)
    
    sun_r = int(round(radius * 0.68))
    sun_cy = int(round(cy - radius * 0.05))
    draw.pieslice([(cx - sun_r, sun_cy - sun_r), (cx + sun_r, sun_cy + sun_r)], start=180, end=360, fill=stroke_color)
    
    hbar_w = int(round(radius * 2.7))
    hbar_h = max(2, int(round(radius * 0.16)))
    bar_y = int(round(cy + radius * 0.05))
    draw.rectangle([(cx - hbar_w // 2, bar_y), (cx + hbar_w // 2, bar_y + hbar_h)], fill=horizon_color)

# -------------------------------------------------------------------------
# 1. Profile Images (800x800 for Twitter/X, Facebook, LinkedIn, Instagram, WhatsApp)
# -------------------------------------------------------------------------
def generate_profile_images():
    size = (800, 800)
    
    # Variant A: Primary Brand Profile (Navy Background + Gold & White Horizon Emblem)
    img_navy = Image.new('RGB', size, NAVY_PRIMARY)
    draw_n = ImageDraw.Draw(img_navy)
    
    # Outer double gold ring with 10% safe margin for circular social crops
    draw_n.ellipse([(40, 40), (760, 760)], outline=GOLD, width=10)
    draw_n.ellipse([(60, 60), (740, 740)], outline=NAVY_LIGHT, width=4)
    
    # Emblem centered
    draw_official_rising_sun(draw_n, cx=400, cy=350, radius=150, stroke_color=WHITE, horizon_color=GOLD)
    
    f_serif, f_sans, f_sans_bold = get_fonts(serif_size=42, sans_size=22, bold_sans_size=24)
    
    # Brand Text below emblem
    text_title = "THE DAILY MONITOR"
    bbox_t = draw_n.textbbox((0, 0), text_title, font=f_serif)
    tw_t = bbox_t[2] - bbox_t[0]
    draw_n.text(((800 - tw_t) // 2, 570), text_title, fill=WHITE, font=f_serif)
    
    tagline = "THE WORLD, CLEARLY REPORTED."
    bbox_tag = draw_n.textbbox((0, 0), tagline, font=f_sans_bold)
    tw_tag = bbox_tag[2] - bbox_tag[0]
    draw_n.text(((800 - tw_tag) // 2, 630), tagline, fill=GOLD, font=f_sans_bold)
    
    # Save standard profile image
    img_navy.save(os.path.join(SOCIAL_DIR, 'profile_primary_navy.png'), 'PNG', optimize=True)
    img_navy.save(os.path.join(SOCIAL_DIR, 'profile_primary_navy.jpg'), 'JPEG', quality=95)
    
    # Save platform-specific named copies for convenience
    img_navy.save(os.path.join(SOCIAL_DIR, 'twitter_profile_picture.png'), 'PNG')
    img_navy.save(os.path.join(SOCIAL_DIR, 'twitter_profile_picture.jpg'), 'JPEG', quality=95)
    img_navy.save(os.path.join(SOCIAL_DIR, 'facebook_profile_picture.png'), 'PNG')
    img_navy.save(os.path.join(SOCIAL_DIR, 'facebook_profile_picture.jpg'), 'JPEG', quality=95)
    img_navy.save(os.path.join(SOCIAL_DIR, 'instagram_profile_avatar.png'), 'PNG')
    img_navy.save(os.path.join(SOCIAL_DIR, 'instagram_profile_avatar.jpg'), 'JPEG', quality=95)
    img_navy.save(os.path.join(SOCIAL_DIR, 'linkedin_profile_logo.png'), 'PNG')
    img_navy.save(os.path.join(SOCIAL_DIR, 'linkedin_profile_logo.jpg'), 'JPEG', quality=95)
    img_navy.save(os.path.join(SOCIAL_DIR, 'whatsapp_channel_icon.png'), 'PNG')
    img_navy.save(os.path.join(SOCIAL_DIR, 'whatsapp_channel_icon.jpg'), 'JPEG', quality=95)

    # Variant B: Minimal Monogram Avatar (Clean Symbol only - great for small mobile previews)
    img_symbol = Image.new('RGB', size, NAVY_DEEP)
    draw_s = ImageDraw.Draw(img_symbol)
    draw_s.ellipse([(50, 50), (750, 750)], outline=GOLD, width=12)
    draw_official_rising_sun(draw_s, cx=400, cy=400, radius=210, stroke_color=WHITE, horizon_color=GOLD)
    img_symbol.save(os.path.join(SOCIAL_DIR, 'profile_minimal_symbol.png'), 'PNG', optimize=True)
    img_symbol.save(os.path.join(SOCIAL_DIR, 'profile_minimal_symbol.jpg'), 'JPEG', quality=95)

    print("[OK] Profile images generated (Primary & Minimal for X, FB, IG, LinkedIn, WhatsApp)")

# -------------------------------------------------------------------------
# 2. Twitter / X Header Banner (1500 x 500, 3:1)
# -------------------------------------------------------------------------
def generate_twitter_header():
    width, height = 1500, 500
    img = Image.new('RGB', (width, height), NAVY_DEEP)
    draw = ImageDraw.Draw(img)
    
    # Outer border & decorative pinstripes
    draw.rectangle([(20, 20), (width - 20, height - 20)], outline=NAVY_LIGHT, width=2)
    draw.rectangle([(26, 26), (width - 26, height - 26)], outline=GOLD, width=3)
    
    # Subtle geometric grid pattern in the right corner
    for x in range(1000, 1450, 45):
        draw.line([(x, 30), (x + 100, 470)], fill=(18, 32, 58), width=1)
        
    f_serif_large, f_sans, f_sans_bold = get_fonts(serif_size=68, sans_size=22, bold_sans_size=26)
    f_desk, _, _ = get_fonts(serif_size=28, sans_size=18, bold_sans_size=20)
    
    # Note: Twitter avatar covers bottom-left roughly (x: 40-250, y: 300-500).
    # Content is strategically placed in the center and right to preserve 100% visibility!
    
    # Brand Rising Sun Symbol (Right of Center)
    draw_official_rising_sun(draw, cx=520, cy=200, radius=85, stroke_color=WHITE, horizon_color=GOLD)
    
    # Title & Tagline
    draw.text((640, 145), "THE DAILY MONITOR", fill=WHITE, font=f_serif_large)
    draw.line([(640, 230), (1350, 230)], fill=GOLD, width=4)
    draw.text((645, 245), "THE WORLD, CLEARLY REPORTED.", fill=GOLD_LIGHT, font=f_sans_bold)
    
    # Desk Highlights Strip
    desks_text = "NIGERIA  •  POLITICS  •  WORLD  •  AFRICA  •  BUSINESS  •  TECH  •  ANALYSIS"
    draw.text((645, 290), desks_text, fill=MUTED_BLUE, font=f_desk)
    
    # Top Edition Badge
    badge_rect = [(640, 85), (860, 120)]
    draw.rectangle(badge_rect, fill=GOLD)
    draw.text((655, 93), "DIGITAL NEWSPAPER", fill=NAVY_DEEP, font=f_sans_bold)
    
    # Bottom Verified Domain & Slogan
    draw.text((645, 410), "thedailymonitor.com.ng", fill=WHITE, font=f_sans_bold)
    draw.text((960, 410), "Independent Journalism • Verified Reporting", fill=MUTED_BLUE, font=f_sans)
    
    img.save(os.path.join(SOCIAL_DIR, 'twitter_header_banner.png'), 'PNG', optimize=True)
    img.save(os.path.join(SOCIAL_DIR, 'twitter_header_banner.jpg'), 'JPEG', quality=95)
    print("[OK] Twitter/X header banner generated (1500x500)")

# -------------------------------------------------------------------------
# 3. Facebook Cover Banner (1640 x 924, 16:9 safe zone)
# -------------------------------------------------------------------------
def generate_facebook_cover():
    width, height = 1640, 924
    img = Image.new('RGB', (width, height), NAVY_PRIMARY)
    draw = ImageDraw.Draw(img)
    
    # Pinstripe framing
    draw.rectangle([(30, 30), (width - 30, height - 30)], outline=GOLD, width=4)
    draw.rectangle([(42, 42), (width - 42, height - 42)], outline=NAVY_LIGHT, width=2)
    
    # Rising Sun Symbol prominently centered
    draw_official_rising_sun(draw, cx=width // 2, cy=330, radius=160, stroke_color=WHITE, horizon_color=GOLD)
    
    f_serif_huge, f_sans, f_sans_bold = get_fonts(serif_size=82, sans_size=28, bold_sans_size=32)
    f_desk, _, _ = get_fonts(serif_size=32, sans_size=24, bold_sans_size=28)
    
    # Title
    title = "THE DAILY MONITOR"
    bbox_t = draw.textbbox((0, 0), title, font=f_serif_huge)
    tw = bbox_t[2] - bbox_t[0]
    draw.text(((width - tw) // 2, 530), title, fill=WHITE, font=f_serif_huge)
    
    # Gold Accent Line
    draw.line([(width // 2 - 280, 630), (width // 2 + 280, 630)], fill=GOLD, width=5)
    
    # Tagline
    tagline = "THE WORLD, CLEARLY REPORTED."
    bbox_tag = draw.textbbox((0, 0), tagline, font=f_sans_bold)
    tw_tag = bbox_tag[2] - bbox_tag[0]
    draw.text(((width - tw_tag) // 2, 655), tagline, fill=GOLD, font=f_sans_bold)
    
    # Newsroom statement
    statement = "Digital-First Journalism for Nigeria, Africa and the Global Community"
    bbox_st = draw.textbbox((0, 0), statement, font=f_sans)
    tw_st = bbox_st[2] - bbox_st[0]
    draw.text(((width - tw_st) // 2, 715), statement, fill=MUTED_BLUE, font=f_sans)
    
    # Official URL pill
    draw.text((width // 2 - 120, 800), "thedailymonitor.com.ng", fill=WHITE, font=f_sans_bold)
    
    img.save(os.path.join(SOCIAL_DIR, 'facebook_cover_banner.png'), 'PNG', optimize=True)
    img.save(os.path.join(SOCIAL_DIR, 'facebook_cover_banner.jpg'), 'JPEG', quality=95)
    print("[OK] Facebook cover banner generated (1640x924)")

# -------------------------------------------------------------------------
# 4. LinkedIn Company Banner (1584 x 396, 4:1)
# -------------------------------------------------------------------------
def generate_linkedin_banner():
    width, height = 1584, 396
    img = Image.new('RGB', (width, height), NAVY_DEEP)
    draw = ImageDraw.Draw(img)
    
    # Gold border
    draw.rectangle([(15, 15), (width - 15, height - 15)], outline=GOLD, width=3)
    
    f_serif, f_sans, f_sans_bold = get_fonts(serif_size=58, sans_size=20, bold_sans_size=24)
    
    # Brand mark left-center
    draw_official_rising_sun(draw, cx=440, cy=198, radius=80, stroke_color=WHITE, horizon_color=GOLD)
    
    # Title & Corporate Media Description
    draw.text((560, 110), "THE DAILY MONITOR", fill=WHITE, font=f_serif)
    draw.line([(560, 185), (1350, 185)], fill=GOLD, width=3)
    draw.text((565, 205), "THE WORLD, CLEARLY REPORTED.   •   INDEPENDENT MEDIA", fill=GOLD, font=f_sans_bold)
    draw.text((565, 245), "National, continental and international journalism headquartered in Lagos, Nigeria.", fill=MUTED_BLUE, font=f_sans)
    draw.text((565, 285), "Official Publication: thedailymonitor.com.ng", fill=WHITE, font=f_sans)
    
    img.save(os.path.join(SOCIAL_DIR, 'linkedin_company_banner.png'), 'PNG', optimize=True)
    img.save(os.path.join(SOCIAL_DIR, 'linkedin_company_banner.jpg'), 'JPEG', quality=95)
    print("[OK] LinkedIn company banner generated (1584x396)")

# -------------------------------------------------------------------------
# 5. YouTube Channel Banner (2560 x 1440, with standard 1546x423 safe area)
# -------------------------------------------------------------------------
def generate_youtube_banner():
    width, height = 2560, 1440
    img = Image.new('RGB', (width, height), NAVY_DEEP)
    draw = ImageDraw.Draw(img)
    
    # Safe area vertical limits: y: 508 to 931 (height 423)
    # Safe area horizontal limits: x: 507 to 2053 (width 1546)
    
    # Background subtle styling outside safe area
    for y in range(0, height, 40):
        draw.line([(0, y), (width, y)], fill=(14, 25, 48), width=1)
        
    # Safe area decorative frame
    draw.rectangle([(507, 508), (2053, 931)], outline=GOLD, width=3)
    draw.rectangle([(517, 518), (2043, 921)], fill=NAVY_PRIMARY)
    
    f_serif_large, f_sans, f_sans_bold = get_fonts(serif_size=92, sans_size=32, bold_sans_size=36)
    
    # Draw Symbol inside safe area
    draw_official_rising_sun(draw, cx=820, cy=720, radius=130, stroke_color=WHITE, horizon_color=GOLD)
    
    # Text block
    draw.text((1000, 620), "THE DAILY MONITOR", fill=WHITE, font=f_serif_large)
    draw.line([(1000, 730), (1950, 730)], fill=GOLD, width=5)
    draw.text((1005, 755), "THE WORLD, CLEARLY REPORTED.", fill=GOLD, font=f_sans_bold)
    draw.text((1005, 810), "Video Reports • Investigative Journalism • Special Coverage", fill=MUTED_BLUE, font=f_sans)
    
    img.save(os.path.join(SOCIAL_DIR, 'youtube_channel_banner.png'), 'PNG', optimize=True)
    img.save(os.path.join(SOCIAL_DIR, 'youtube_channel_banner.jpg'), 'JPEG', quality=95)
    print("[OK] YouTube channel banner generated (2560x1440 with safe area)")

# -------------------------------------------------------------------------
# 6. Social Feed Post / Quote Card Template (1080 x 1080, 1:1)
# -------------------------------------------------------------------------
def generate_social_post_template():
    size = (1080, 1080)
    img = Image.new('RGB', size, NAVY_PRIMARY)
    draw = ImageDraw.Draw(img)
    
    # Outer gold pinstripe
    draw.rectangle([(30, 30), (1050, 1050)], outline=GOLD, width=4)
    draw.rectangle([(40, 40), (1040, 1040)], outline=NAVY_LIGHT, width=2)
    
    f_serif, f_sans, f_sans_bold = get_fonts(serif_size=52, sans_size=24, bold_sans_size=28)
    f_quote, _, _ = get_fonts(serif_size=46, sans_size=24, bold_sans_size=28)
    
    # Top Brand Header
    draw_official_rising_sun(draw, cx=110, cy=105, radius=40, stroke_color=WHITE, horizon_color=GOLD)
    draw.text((170, 85), "THE DAILY MONITOR", fill=WHITE, font=f_serif)
    draw.line([(60, 160), (1020, 160)], fill=GOLD, width=2)
    
    # Center Quote/Headline area
    quote_box = [(90, 260), (990, 820)]
    draw.rectangle(quote_box, fill=NAVY_DEEP, outline=NAVY_LIGHT, width=2)
    
    # Large quotation mark
    draw.text((120, 270), "“", fill=GOLD, font=ImageFont.truetype("georgia.ttf", 130) if os.path.exists("C:/Windows/Fonts/georgia.ttf") else f_serif)
    
    headline_text = "Verified reporting is not merely\nour policy—it is our public duty\nto every reader in Nigeria and\naround the world."
    draw.text((150, 420), headline_text, fill=WHITE, font=f_quote, spacing=14)
    
    # Attribution
    draw.text((150, 720), "— THE DAILY MONITOR EDITORIAL CHARTER", fill=GOLD, font=f_sans_bold)
    
    # Bottom Bar
    draw.line([(60, 930), (1020, 930)], fill=GOLD, width=2)
    draw.text((80, 965), "THE WORLD, CLEARLY REPORTED.", fill=GOLD_LIGHT, font=f_sans_bold)
    draw.text((720, 965), "thedailymonitor.com.ng", fill=WHITE, font=f_sans_bold)
    
    img.save(os.path.join(SOCIAL_DIR, 'social_post_square_1080x1080.png'), 'PNG', optimize=True)
    img.save(os.path.join(SOCIAL_DIR, 'social_post_square_1080x1080.jpg'), 'JPEG', quality=95)
    print("[OK] Social feed post template generated (1080x1080)")

# -------------------------------------------------------------------------
# 7. Breaking News Social Announcement Card (1200 x 675, 16:9)
# -------------------------------------------------------------------------
def generate_breaking_news_card():
    width, height = 1200, 675
    img = Image.new('RGB', (width, height), NAVY_DEEP)
    draw = ImageDraw.Draw(img)
    
    # Top urgent red header bar
    draw.rectangle([(0, 0), (width, 100)], fill=RED_BREAKING)
    
    f_serif_h, f_sans, f_sans_bold = get_fonts(serif_size=52, sans_size=24, bold_sans_size=32)
    f_breaking_title, _, _ = get_fonts(serif_size=46, sans_size=24, bold_sans_size=40)
    
    # Breaking News Tag
    draw.text((60, 28), "BREAKING NEWS", fill=WHITE, font=f_sans_bold)
    draw.text((900, 32), "THE DAILY MONITOR", fill=WHITE, font=f_sans)
    
    # Card Body Framing
    draw.rectangle([(40, 130), (width - 40, height - 40)], outline=GOLD, width=3)
    draw.rectangle([(48, 138), (width - 48, height - 48)], fill=NAVY_PRIMARY)
    
    # Symbol
    draw_official_rising_sun(draw, cx=130, cy=220, radius=55, stroke_color=WHITE, horizon_color=GOLD)
    draw.text((210, 195), "EDITORIAL SPECIAL REPORT", fill=GOLD, font=f_sans_bold)
    draw.line([(210, 245), (1100, 245)], fill=NAVY_LIGHT, width=2)
    
    # Breaking Headline placeholder
    headline = "Central Bank Accelerates Foreign Exchange Reforms:\nLiquidity Measures Outlined to Support Industrial Growth"
    draw.text((100, 310), headline, fill=WHITE, font=f_breaking_title, spacing=16)
    
    # Footer of card
    draw.line([(80, 550), (1120, 550)], fill=GOLD, width=2)
    draw.text((100, 575), "Full verified story at: thedailymonitor.com.ng", fill=WHITE, font=f_sans_bold)
    draw.text((820, 575), "The World, Clearly Reported.", fill=GOLD, font=f_sans)
    
    img.save(os.path.join(SOCIAL_DIR, 'social_breaking_news_card_1200x675.png'), 'PNG', optimize=True)
    img.save(os.path.join(SOCIAL_DIR, 'social_breaking_news_card_1200x675.jpg'), 'JPEG', quality=95)
    print("[OK] Breaking news social card generated (1200x675)")

# -------------------------------------------------------------------------
# 8. Instagram Story / WhatsApp Status Portrait Template (1080 x 1920, 9:16)
# -------------------------------------------------------------------------
def generate_story_template():
    width, height = 1080, 1920
    img = Image.new('RGB', (width, height), NAVY_PRIMARY)
    draw = ImageDraw.Draw(img)
    
    # Outer gold frame
    draw.rectangle([(35, 35), (width - 35, height - 35)], outline=GOLD, width=4)
    draw.rectangle([(48, 48), (width - 48, height - 48)], outline=NAVY_LIGHT, width=2)
    
    # Header area (Safe from notch/status bars)
    draw_official_rising_sun(draw, cx=width // 2, cy=240, radius=90, stroke_color=WHITE, horizon_color=GOLD)
    
    f_serif_l, f_sans, f_sans_bold = get_fonts(serif_size=64, sans_size=28, bold_sans_size=32)
    f_quote, _, _ = get_fonts(serif_size=52, sans_size=28, bold_sans_size=36)
    
    title = "THE DAILY MONITOR"
    bbox_t = draw.textbbox((0, 0), title, font=f_serif_l)
    tw = bbox_t[2] - bbox_t[0]
    draw.text(((width - tw) // 2, 360), title, fill=WHITE, font=f_serif_l)
    
    draw.line([(width // 2 - 200, 445), (width // 2 + 200, 445)], fill=GOLD, width=4)
    
    tagline = "THE DAILY BRIEFING"
    bbox_tag = draw.textbbox((0, 0), tagline, font=f_sans_bold)
    tw_tag = bbox_tag[2] - bbox_tag[0]
    draw.text(((width - tw_tag) // 2, 470), tagline, fill=GOLD, font=f_sans_bold)
    
    # Main Content Area Box
    box_rect = [(90, 600), (990, 1550)]
    draw.rectangle(box_rect, fill=NAVY_DEEP, outline=NAVY_LIGHT, width=2)
    
    # Headline in story
    draw.text((140, 660), "TOP HEADLINES TODAY", fill=GOLD, font=f_sans_bold)
    draw.line([(140, 715), (940, 715)], fill=GOLD_DARK, width=2)
    
    headlines = [
        "1. Central Bank Expands Foreign Exchange Interventions",
        "2. National Assembly Public Hearing on Critical Infrastructure",
        "3. African Union Summit Reaches Renewable Grid Consensus",
        "4. Indigenous AI Natural Language Translation Engine Unveiled"
    ]
    
    y_offset = 770
    for h in headlines:
        draw.text((140, y_offset), h, fill=WHITE, font=f_sans_bold)
        draw.line([(140, y_offset + 70), (940, y_offset + 70)], fill=(25, 42, 74), width=1)
        y_offset += 160
        
    # Call to action footer
    draw.text((140, 1450), "Swipe up or tap link for full coverage", fill=MUTED_BLUE, font=f_sans)
    
    # Bottom Footer Branding
    draw.line([(90, 1680), (990, 1680)], fill=GOLD, width=3)
    draw.text((width // 2 - 170, 1720), "thedailymonitor.com.ng", fill=WHITE, font=f_sans_bold)
    draw.text((width // 2 - 180, 1770), "The World, Clearly Reported.", fill=GOLD, font=f_sans)
    
    img.save(os.path.join(SOCIAL_DIR, 'story_status_portrait_1080x1920.png'), 'PNG', optimize=True)
    img.save(os.path.join(SOCIAL_DIR, 'story_status_portrait_1080x1920.jpg'), 'JPEG', quality=95)
    print("[OK] Story / Status portrait template generated (1080x1920)")

if __name__ == '__main__':
    generate_profile_images()
    generate_twitter_header()
    generate_facebook_cover()
    generate_linkedin_banner()
    generate_youtube_banner()
    generate_social_post_template()
    generate_breaking_news_card()
    generate_story_template()
    print("Full Social Media Brand Kit successfully generated!")
