from pathlib import Path
from PIL import Image
from playwright.sync_api import sync_playwright

OUT_DIR = Path(__file__).resolve().parent
HTML_PATH = OUT_DIR / "etiqueta_dermo_gut_250g_v2.html"
CHROME_EXE = Path(r"C:\Program Files\Google\Chrome\Application\chrome.exe")

PDF_IMPRENTA = OUT_DIR / "Etiqueta_DermoGut_Superboost_250g_IMPRENTA_10x14.5cm_v2.pdf"
PDF_CARTA = OUT_DIR / "Etiqueta_DermoGut_Superboost_250g_PLIEGO_CARTA_v2.pdf"
PNG_FRENTE = OUT_DIR / "Etiqueta_DermoGut_Superboost_250g_Frente_300DPI.png"
PNG_REVERSO = OUT_DIR / "Etiqueta_DermoGut_Superboost_250g_Reverso_300DPI.png"

TARGET_PX = (1181, 1713)  # 100mm x 145mm a 300 DPI exactos


def render_all() -> None:
    uri = HTML_PATH.resolve().as_uri()

    with sync_playwright() as p:
        launch_kwargs = {"headless": True}
        if CHROME_EXE.exists():
            launch_kwargs["executable_path"] = str(CHROME_EXE)
        else:
            launch_kwargs["channel"] = "chrome"

        browser = p.chromium.launch(**launch_kwargs)

        try:
            # 1. PDF Imprenta (2 páginas vectoriales: 118x163mm con sangrado 3mm y marcas de corte)
            ctx_pdf = browser.new_context(viewport={"width": 900, "height": 1200})
            page = ctx_pdf.new_page()
            page.goto(f"{uri}?mode=imprenta", wait_until="networkidle")
            page.pdf(
                path=str(PDF_IMPRENTA),
                width="118mm",
                height="163mm",
                print_background=True,
                prefer_css_page_size=True,
                margin={"top": "0mm", "right": "0mm", "bottom": "0mm", "left": "0mm"},
            )

            # 2. PDF Carta Horizontal (1 página 279.4x215.9mm, escala 1:1 para prueba física)
            page.goto(f"{uri}?mode=carta", wait_until="networkidle")
            page.pdf(
                path=str(PDF_CARTA),
                width="279.4mm",
                height="215.9mm",
                print_background=True,
                prefer_css_page_size=True,
                margin={"top": "0mm", "right": "0mm", "bottom": "0mm", "left": "0mm"},
            )
            ctx_pdf.close()

            # 3. PNG 300 DPI Frente y Reverso (100x145mm exactos = 1181x1713 px)
            # 100mm at 96dpi = 377.9528px, 145mm at 96dpi = 548.0315px; scale 3.125 = 300 DPI
            ctx_png = browser.new_context(
                viewport={"width": 450, "height": 650},
                device_scale_factor=3.125,
            )
            png_page = ctx_png.new_page()

            for mode, out_png, selector in [
                ("frente", PNG_FRENTE, ".page-frente .trim-box"),
                ("reverso", PNG_REVERSO, ".page-reverso .trim-box"),
            ]:
                png_page.goto(f"{uri}?mode={mode}", wait_until="networkidle")
                png_page.locator(selector).screenshot(path=str(out_png), type="png")
                with Image.open(out_png) as im:
                    if im.size != TARGET_PX:
                        im = im.resize(TARGET_PX, Image.Resampling.LANCZOS)
                    im.save(out_png, format="PNG", dpi=(300, 300), optimize=True)

            ctx_png.close()
        finally:
            browser.close()

    for path in (PDF_IMPRENTA, PDF_CARTA, PNG_FRENTE, PNG_REVERSO):
        size_kb = path.stat().st_size / 1024
        extra = ""
        if path.suffix.lower() == ".png":
            with Image.open(path) as im:
                extra = f" | {im.size[0]}x{im.size[1]} px | DPI={im.info.get('dpi')}"
        print(f"OK: {path.name} ({size_kb:.1f} KB{extra})")


if __name__ == "__main__":
    render_all()
