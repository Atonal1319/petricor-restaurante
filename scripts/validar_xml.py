import sys
from pathlib import Path

from lxml import etree

carpeta = Path(__file__).resolve().parent.parent / "public" / "data"
archivo_xml = Path(sys.argv[1]) if len(sys.argv) > 1 else carpeta / "menu.xml"
esquema = etree.XMLSchema(etree.parse(str(carpeta / "menu.xsd")))

try:
    documento = etree.parse(str(archivo_xml))
except etree.XMLSyntaxError as error:
    print(f"XML mal formado: {error}")
    sys.exit(1)

if esquema.validate(documento):
    total = len(documento.getroot().findall("platillo"))
    print(f"{archivo_xml.name} es válido: {total} platillos.")
else:
    for error in esquema.error_log:
        print(f"Línea {error.line}: {error.message}")
    sys.exit(1)
