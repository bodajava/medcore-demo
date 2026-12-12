import QRCode from 'qrcode'
import JsBarcode from 'jsbarcode'

export async function generateQrDataUrl(text: string): Promise<string> {
  return QRCode.toDataURL(text, {
    margin: 1,
    width: 200,
    color: { dark: '#038387', light: '#ffffff' },
  })
}

export function generateBarcodeDataUrl(text: string): string {
  const canvas = document.createElement('canvas')
  JsBarcode(canvas, text, {
    format: 'CODE128',
    width: 2,
    height: 60,
    displayValue: true,
    fontSize: 14,
    margin: 8,
  })
  return canvas.toDataURL('image/png')
}
