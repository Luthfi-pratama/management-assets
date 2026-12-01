import { PageHeader } from '@/components/display/page-header';
import { Field } from '@/components/form/field';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';
import { Html5Qrcode } from 'html5-qrcode';
import {
    AlertTriangle,
    Camera,
    Flashlight,
    QrCode,
    Search,
} from 'lucide-react';
import { FormEvent, useCallback, useEffect, useRef, useState } from 'react';

function extractAssetCode(raw: string): string {
    const trimmed = raw.trim();
    if (!trimmed) return '';

    try {
        if (trimmed.startsWith('http://') || trimmed.startsWith('https://')) {
            const url = new URL(trimmed);
            const parts = url.pathname.split('/').filter(Boolean);
            const aIdx = parts.indexOf('a');
            if (aIdx !== -1 && parts[aIdx + 1]) {
                return decodeURIComponent(parts[aIdx + 1]);
            }
            return decodeURIComponent(parts[parts.length - 1] || '');
        }
    } catch {
        // Fallback to raw trimmed code
    }

    return trimmed.replace(/^\/?a\//, '');
}

export default function ScanIndex() {
    const scannerRef = useRef<Html5Qrcode | null>(null);
    const readerId = 'sim-aset-qr-reader';

    const [manualCode, setManualCode] = useState('');
    const [scanning, setScanning] = useState(false);
    const [cameraError, setCameraError] = useState<string | null>(null);
    const [torchSupported, setTorchSupported] = useState(false);
    const [torchOn, setTorchOn] = useState(false);

    const navigateToAsset = useCallback((decodedText: string) => {
        const code = extractAssetCode(decodedText);
        if (!code) return;
        router.visit(route('assets.qr', code));
    }, []);

    const stopScanner = useCallback(async () => {
        const instance = scannerRef.current;
        if (!instance) return;
        try {
            if (instance.isScanning) {
                await instance.stop();
            }
            instance.clear();
        } catch {
            // Ignore cleanup errors
        } finally {
            setScanning(false);
            setTorchOn(false);
            setTorchSupported(false);
        }
    }, []);

    const startScanner = useCallback(async () => {
        setCameraError(null);

        const isSecure =
            window.isSecureContext ||
            window.location.hostname === 'localhost' ||
            window.location.hostname === '127.0.0.1';

        if (!isSecure) {
            setCameraError(
                'Kamera browser hanya dapat diakses melalui koneksi HTTPS atau localhost. Gunakan input kode manual di bawah ini.',
            );
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setCameraError(
                'Peramban atau perangkat ini tidak mendukung akses kamera. Silakan masukkan kode inventaris secara manual.',
            );
            return;
        }

        try {
            await stopScanner();
            const html5Qr = new Html5Qrcode(readerId);
            scannerRef.current = html5Qr;

            await html5Qr.start(
                { facingMode: 'environment' },
                {
                    fps: 10,
                    qrbox: { width: 220, height: 220 },
                },
                (decodedText) => {
                    void stopScanner();
                    navigateToAsset(decodedText);
                },
                () => {
                    // Per-frame scan misses are expected; stay silent
                },
            );

            setScanning(true);

            try {
                const trackCapabilities =
                    html5Qr.getRunningTrackCameraCapabilities();
                setTorchSupported(
                    trackCapabilities.torchFeature().isSupported(),
                );
            } catch {
                setTorchSupported(false);
            }
        } catch (err) {
            const msg =
                err instanceof Error &&
                err.message.toLowerCase().includes('permission')
                    ? 'Izin kamera ditolak oleh pengguna. Aktifkan izin kamera pada peramban atau gunakan input kode manual.'
                    : 'Kamera belakang tidak dapat diakses. Pastikan izin kamera aktif atau gunakan input kode manual di bawah.';
            setCameraError(msg);
            setScanning(false);
        }
    }, [navigateToAsset, stopScanner]);

    useEffect(() => {
        void startScanner();
        return () => {
            void stopScanner();
        };
    }, [startScanner, stopScanner]);

    const toggleTorch = async () => {
        const instance = scannerRef.current;
        if (!instance || !torchSupported) return;
        try {
            const nextState = !torchOn;
            await instance
                .getRunningTrackCameraCapabilities()
                .torchFeature()
                .apply(nextState);
            setTorchOn(nextState);
        } catch {
            // Ignore unsupported torch errors
        }
    };

    const handleManualSubmit = (e: FormEvent) => {
        e.preventDefault();
        navigateToAsset(manualCode);
    };

    return (
        <AppLayout>
            <Head title="Scan QR Aset" />

            <PageHeader
                title="Scan QR Aset"
                description="Arahkan kamera ke label QR pada aset untuk membuka profil dan riwayatnya."
            />

            <div className="mx-auto max-w-lg space-y-6">
                {/* Scanner Frame (design.md §4.16: rounded 16px, orange border) */}
                <Card className="overflow-hidden p-4 sm:p-6">
                    <div className="relative overflow-hidden rounded-[var(--radius-lg)] border-2 border-[var(--color-primary)] bg-[var(--color-dark)]">
                        <div
                            id={readerId}
                            className="min-h-[260px] w-full [&>video]:object-cover"
                        />
                        {!scanning && !cameraError && (
                            <div className="flex min-h-[260px] flex-col items-center justify-center gap-2 p-6 text-center text-white">
                                <Camera className="h-8 w-8 text-[var(--color-primary)]" />
                                <span className="text-sm">
                                    Menghubungkan ke kamera…
                                </span>
                            </div>
                        )}
                    </div>

                    {cameraError && (
                        <div className="mt-4 flex items-start gap-2.5 rounded-[var(--radius-md)] bg-[var(--color-warning-soft)] p-3 text-xs text-[var(--color-warning)]">
                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
                            <div className="space-y-1">
                                <p className="font-medium">{cameraError}</p>
                            </div>
                        </div>
                    )}

                    <div className="mt-4 flex flex-wrap items-center justify-between gap-2">
                        {scanning ? (
                            <Button
                                variant="secondary"
                                size="sm"
                                onClick={() => void stopScanner()}
                            >
                                Hentikan Kamera
                            </Button>
                        ) : (
                            <Button
                                variant="secondary"
                                size="sm"
                                onClick={() => void startScanner()}
                            >
                                <Camera className="h-4 w-4" />
                                <span>Aktifkan Kamera</span>
                            </Button>
                        )}

                        {torchSupported && (
                            <Button
                                variant={torchOn ? 'primary' : 'secondary'}
                                size="sm"
                                onClick={() => void toggleTorch()}
                            >
                                <Flashlight className="h-4 w-4" />
                                <span>
                                    {torchOn
                                        ? 'Matikan Senter'
                                        : 'Nyalakan Senter'}
                                </span>
                            </Button>
                        )}
                    </div>
                </Card>

                {/* Manual Entry */}
                <Card className="p-4 sm:p-6">
                    <form onSubmit={handleManualSubmit} className="space-y-4">
                        <div className="flex items-center gap-2 text-sm font-semibold text-[var(--color-text)]">
                            <QrCode className="h-4 w-4 text-[var(--color-primary)]" />
                            <span>Input Kode Inventaris Manual</span>
                        </div>
                        <Field
                            label="Kode Inventaris / URL QR"
                            name="manual_code"
                            icon={Search}
                            value={manualCode}
                            onChange={(e) => setManualCode(e.target.value)}
                            placeholder="Contoh: MED-2026-00001"
                            required
                        />
                        <Button
                            type="submit"
                            variant="primary"
                            size="lg"
                            className="w-full"
                        >
                            Buka Profil Aset
                        </Button>
                    </form>
                </Card>
            </div>
        </AppLayout>
    );
}
