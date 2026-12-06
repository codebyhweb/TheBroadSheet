import os
import re
import subprocess
from PIL import Image

EDGE_PATH = r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
BRAND_DIR = os.path.join(BASE_DIR, 'brand')

svg_files = []
for root, _, files in os.walk(BASE_DIR):
    for f in files:
        if f.lower().endswith('.svg'):
            svg_files.append(os.path.join(root, f))

print(f"Found {len(svg_files)} SVG files to process.")

def get_svg_dimensions(svg_path):
    with open(svg_path, 'r', encoding='utf-8', errors='ignore') as f:
        content = f.read()
    
    # Try width/height attributes
    w_match = re.search(r'width=["\']?(\d+)', content)
    h_match = re.search(r'height=["\']?(\d+)', content)
    if w_match and h_match:
        return int(w_match.group(1)), int(h_match.group(1))
        
    # Try viewBox
    vb_match = re.search(r'viewBox=["\']?[\d\.\-]+\s+[\d\.\-]+\s+(\d+)\s+(\d+)', content)
    if vb_match:
        return int(vb_match.group(1)), int(vb_match.group(2))
        
    return 512, 512

for svg_path in svg_files:
    rel_path = os.path.relpath(svg_path, BASE_DIR)
    dir_name = os.path.dirname(svg_path)
    base_name = os.path.splitext(os.path.basename(svg_path))[0]
    
    png_path = os.path.join(dir_name, f"{base_name}.png")
    jpg_path = os.path.join(dir_name, f"{base_name}.jpg")
    
    orig_w, orig_h = get_svg_dimensions(svg_path)
    
    # Multiplier for high-DPI crisp rendering
    scale = 4 if orig_w < 300 else (2 if orig_w < 800 else 1)
    render_w = orig_w * scale
    render_h = orig_h * scale
    
    # Check background requirement for 'reverse' or 'white' symbols
    is_reverse = 'reverse' in base_name or 'white' in base_name
    bg_color = '#101D36' if is_reverse else 'transparent'
    jpg_bg = (16, 29, 54) if is_reverse else (255, 255, 255)
    
    # Create HTML wrapper to render SVG at exact pixel dimensions without margins
    html_content = f"""<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  * {{ margin: 0; padding: 0; box-sizing: border-box; }}
  html, body {{ width: {render_w}px; height: {render_h}px; background: {bg_color}; overflow: hidden; }}
  svg {{ width: {render_w}px; height: {render_h}px; display: block; }}
</style>
</head>
<body>
{open(svg_path, 'r', encoding='utf-8', errors='ignore').read()}
</body>
</html>"""

    temp_html = os.path.join(dir_name, f"_temp_{base_name}.html")
    temp_shot = os.path.join(dir_name, f"_shot_{base_name}.png")
    
    with open(temp_html, 'w', encoding='utf-8') as f:
        f.write(html_content)
        
    # Render with Edge Headless
    cmd = [
        EDGE_PATH,
        "--headless",
        "--disable-gpu",
        "--hide-scrollbars",
        f"--window-size={render_w},{render_h}",
        f"--screenshot={temp_shot}",
        f"file:///{os.path.abspath(temp_html).replace(os.sep, '/')}"
    ]
    
    subprocess.run(cmd, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    
    if os.path.exists(temp_shot):
        img = Image.open(temp_shot)
        # Crop exactly to render dimensions
        img_cropped = img.crop((0, 0, render_w, render_h))
        
        # Save high-res PNG
        img_cropped.save(png_path, 'PNG', optimize=True)
        
        # Generate matching high-res JPG
        if img_cropped.mode in ('RGBA', 'LA'):
            bg = Image.new('RGB', img_cropped.size, jpg_bg)
            bg.paste(img_cropped, mask=img_cropped.split()[-1])
            bg.save(jpg_path, 'JPEG', quality=95)
        else:
            img_cropped.convert('RGB').save(jpg_path, 'JPEG', quality=95)
            
        print(f"[OK] {rel_path} -> {base_name}.png & {base_name}.jpg ({render_w}x{render_h})")
        
        # Clean up temporary files
        try: os.remove(temp_html)
        except: pass
        try: os.remove(temp_shot)
        except: pass
    else:
        print(f"[WARN] Failed to render screenshot for {rel_path}")

print("All SVGs successfully converted to PNG and JPG!")
