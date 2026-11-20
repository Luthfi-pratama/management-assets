import { cn } from '@/lib/utils';
import React from 'react';

interface TickGaugeProps {
    value: number; // 0 - 100
    numerator?: number | string;
    denominator?: number | string;
    label?: string;
    sublabel?: string;
    className?: string;
}

export const TickGauge: React.FC<TickGaugeProps> = ({
    value,
    numerator,
    denominator,
    label = 'Indeks Kesiapan Alat',
    sublabel,
    className,
}) => {
    const clampedValue = Math.min(100, Math.max(0, value));
    const totalTicks = 40;
    const startAngle = 150; // Degrees
    const endAngle = 390; // 240 degrees sweep
    const totalAngle = endAngle - startAngle;

    const cx = 110;
    const cy = 100;
    const innerRadius = 72;
    const outerRadius = 88;

    const ticks = Array.from({ length: totalTicks }).map((_, i) => {
        const ratio = i / (totalTicks - 1);
        const angleDeg = startAngle + ratio * totalAngle;
        const angleRad = (angleDeg * Math.PI) / 180;

        const x1 = cx + innerRadius * Math.cos(angleRad);
        const y1 = cy + innerRadius * Math.sin(angleRad);
        const x2 = cx + outerRadius * Math.cos(angleRad);
        const y2 = cy + outerRadius * Math.sin(angleRad);

        const isActive = ratio <= clampedValue / 100;

        return {
            x1,
            y1,
            x2,
            y2,
            isActive,
            key: i,
        };
    });

    // Indicator triangle position
    const currentAngleRad =
        ((startAngle + (clampedValue / 100) * totalAngle) * Math.PI) / 180;
    const markerRadius = outerRadius + 6;
    const mx = cx + markerRadius * Math.cos(currentAngleRad);
    const my = cy + markerRadius * Math.sin(currentAngleRad);

    return (
        <div
            className={cn(
                'flex flex-col items-center justify-center p-4',
                className,
            )}
        >
            <div className="relative flex h-[160px] w-[220px] items-center justify-center">
                <svg
                    viewBox="0 0 220 180"
                    className="h-full w-full overflow-visible"
                    aria-label={`Gauge nilai: ${clampedValue}%`}
                >
                    {/* Ticks */}
                    {ticks.map((tick) => (
                        <line
                            key={tick.key}
                            x1={tick.x1}
                            y1={tick.y1}
                            x2={tick.x2}
                            y2={tick.y2}
                            stroke={
                                tick.isActive
                                    ? 'var(--color-primary)'
                                    : '#D9D9D6'
                            }
                            strokeWidth={3}
                            strokeLinecap="round"
                        />
                    ))}

                    {/* Indicator small pointer/dot */}
                    <circle cx={mx} cy={my} r={4} fill="var(--color-dark)" />
                </svg>

                {/* Center text */}
                <div className="pointer-events-none absolute inset-0 top-6 flex flex-col items-center justify-center">
                    <div className="flex items-baseline">
                        <span className="text-4xl font-semibold tabular-nums leading-none text-[var(--color-text)] md:text-5xl">
                            {Math.round(clampedValue)}
                        </span>
                        <span className="ml-0.5 text-xl font-semibold text-[var(--color-text-secondary)]">
                            %
                        </span>
                    </div>
                    {label && (
                        <span className="mt-1 px-4 text-center text-xs font-medium text-[var(--color-text-secondary)]">
                            {label}
                        </span>
                    )}
                </div>
            </div>

            {/* Bottom summary text */}
            <div className="mt-2 text-center text-xs text-[var(--color-text-muted)]">
                {numerator !== undefined && denominator !== undefined ? (
                    <div>
                        Skor Anda{' '}
                        <span className="font-semibold tabular-nums text-[var(--color-primary)]">
                            {numerator} / {denominator}
                        </span>
                    </div>
                ) : null}
                {sublabel && <div className="mt-0.5">{sublabel}</div>}
            </div>
        </div>
    );
};
