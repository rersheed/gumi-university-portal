import QRCode from 'qrcode';
import { useEffect, useState } from 'react';

/** Renders a crisp SVG QR code that prints sharply at any size. */
export default function QrCode({ value, size = 96, className }) {
    const [svg, setSvg] = useState('');

    useEffect(() => {
        if (!value) return;
        QRCode.toString(value, { type: 'svg', margin: 0, errorCorrectionLevel: 'M', color: { dark: '#08361f', light: '#ffffff' } })
            .then(setSvg)
            .catch(() => setSvg(''));
    }, [value]);

    return <div className={className} style={{ width: size, height: size }} role="img" aria-label="Verification QR code" dangerouslySetInnerHTML={{ __html: svg }} />;
}
