import { formatMonthYearWib, formatShortDateWib } from '@/lib/date';
import { cn } from '@/lib/utils';
import type { DashboardTrendMode, DashboardTrendPoint } from '@/types/dashboard';
import { Area, Bar, CartesianGrid, ComposedChart, Line, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';

const modes: Array<{ value: DashboardTrendMode; label: string }> = [
    { value: 'daily', label: 'Harian' },
    { value: 'weekly', label: 'Mingguan' },
    { value: 'monthly', label: 'Bulanan' },
];

interface TrendPanelProps {
    points: DashboardTrendPoint[];
    mode: DashboardTrendMode;
    rangeLabel: string;
    onModeChange: (mode: DashboardTrendMode) => void;
}

export function TrendPanel({ points, mode, rangeLabel, onModeChange }: TrendPanelProps) {
    const isBar = mode !== 'daily';
    const cursor = isBar
        ? { fill: 'var(--primary-foreground)', fillOpacity: 0.06 }
        : { stroke: 'var(--primary-foreground)', strokeOpacity: 0.2, strokeDasharray: '3 3' };
    const data = points.map((point) => ({
        ...point,
        label: mode === 'monthly' ? formatMonthYearWib(point.start) : formatShortDateWib(point.start),
    }));
    // A single day still needs a visible marker; a line with one point draws nothing.
    const showPoint = data.length === 1;

    return (
        <section className="bg-primary text-primary-foreground flex h-full min-w-0 flex-col rounded-[20px] p-5 sm:p-6" aria-labelledby="trend-title">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div className="min-w-0">
                    <h2 id="trend-title" className="font-display text-[22px] leading-tight font-medium tracking-[-0.01em]">
                        Arus permohonan
                    </h2>
                    <p className="text-primary-foreground/60 mt-1 text-xs">{rangeLabel}</p>
                </div>

                <div
                    className="bg-primary-foreground/10 flex w-full shrink-0 items-center gap-0.5 rounded-full p-0.5 sm:w-auto"
                    role="group"
                    aria-label="Rentang grafik"
                >
                    {modes.map((item) => (
                        <button
                            key={item.value}
                            type="button"
                            aria-pressed={mode === item.value}
                            onClick={() => onModeChange(item.value)}
                            className={cn(
                                'focus-visible:ring-primary-foreground/25 h-11 flex-1 rounded-full px-3 text-[11px] font-medium whitespace-nowrap transition-colors duration-150 ease-out focus-visible:ring-[3px] focus-visible:outline-hidden sm:flex-none',
                                mode === item.value
                                    ? 'bg-primary-foreground text-primary'
                                    : 'text-primary-foreground/65 hover:bg-primary-foreground/10 hover:text-primary-foreground',
                            )}
                        >
                            {item.label}
                        </button>
                    ))}
                </div>
            </div>

            <div className="text-primary-foreground/70 mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-[11px]">
                <span className="flex items-center gap-2">
                    {isBar ? (
                        <span className="bg-primary-foreground size-2.5 rounded-[2px]" aria-hidden="true" />
                    ) : (
                        <span className="bg-primary-foreground h-px w-4" aria-hidden="true" />
                    )}
                    Masuk
                </span>
                <span className="flex items-center gap-2">
                    {isBar ? (
                        <span className="bg-accent-soft size-2.5 rounded-[2px]" aria-hidden="true" />
                    ) : (
                        <span className="border-accent-soft w-4 border-t border-dashed" aria-hidden="true" />
                    )}
                    Selesai
                </span>
            </div>

            <div className="mt-3 min-h-[230px] w-full min-w-0 flex-1 sm:min-h-[260px]">
                <ResponsiveContainer width="100%" height="100%">
                    <ComposedChart
                        data={data}
                        margin={{ top: 12, right: 8, left: 0, bottom: 0 }}
                        barGap={4}
                        barCategoryGap={mode === 'monthly' ? '42%' : '24%'}
                        accessibilityLayer
                    >
                        <CartesianGrid vertical={false} stroke="var(--primary-foreground)" strokeOpacity={0.12} strokeDasharray="3 4" />
                        <XAxis
                            dataKey="label"
                            tickLine={false}
                            axisLine={false}
                            tickMargin={10}
                            interval="preserveStartEnd"
                            minTickGap={28}
                            tick={{ fill: 'var(--primary-foreground)', fillOpacity: 0.62, fontSize: 11 }}
                        />
                        <YAxis
                            width={36}
                            allowDecimals={false}
                            tickLine={false}
                            axisLine={false}
                            tickMargin={8}
                            tick={{ fill: 'var(--primary-foreground)', fillOpacity: 0.62, fontSize: 11 }}
                        />
                        <Tooltip
                            cursor={cursor}
                            contentStyle={{
                                backgroundColor: 'var(--card)',
                                border: '1px solid var(--border)',
                                borderRadius: 12,
                                boxShadow: 'var(--shadow-soft)',
                                padding: '10px 12px',
                            }}
                            labelStyle={{ color: 'var(--muted-foreground)', fontSize: 11, marginBottom: 4 }}
                            itemStyle={{ color: 'var(--foreground)', fontSize: 12, padding: 0 }}
                        />
                        {isBar ? (
                            <>
                                <Bar
                                    dataKey="received"
                                    name="Masuk"
                                    fill="var(--primary-foreground)"
                                    radius={[4, 4, 0, 0]}
                                    maxBarSize={mode === 'monthly' ? 40 : 18}
                                    isAnimationActive={false}
                                />
                                <Bar
                                    dataKey="completed"
                                    name="Selesai"
                                    fill="var(--accent-soft)"
                                    radius={[4, 4, 0, 0]}
                                    maxBarSize={mode === 'monthly' ? 40 : 18}
                                    isAnimationActive={false}
                                />
                            </>
                        ) : (
                            <>
                                <Area
                                    type="monotone"
                                    dataKey="received"
                                    name="Masuk"
                                    fill="var(--primary-foreground)"
                                    fillOpacity={0.05}
                                    stroke="none"
                                    tooltipType="none"
                                    isAnimationActive={false}
                                />
                                <Line
                                    type="monotone"
                                    dataKey="received"
                                    name="Masuk"
                                    stroke="var(--primary-foreground)"
                                    strokeWidth={2}
                                    dot={showPoint ? { r: 3 } : false}
                                    activeDot={{ r: 3.5, strokeWidth: 0 }}
                                    isAnimationActive={false}
                                />
                                <Line
                                    type="monotone"
                                    dataKey="completed"
                                    name="Selesai"
                                    stroke="var(--accent-soft)"
                                    strokeWidth={2}
                                    strokeDasharray="4 4"
                                    dot={showPoint ? { r: 3 } : false}
                                    activeDot={{ r: 3.5, strokeWidth: 0 }}
                                    isAnimationActive={false}
                                />
                            </>
                        )}
                    </ComposedChart>
                </ResponsiveContainer>
            </div>

            <div className="border-primary-foreground/10 mt-4 border-t pt-4">
                <p className="text-primary-foreground/60 text-[11px] leading-relaxed">Dihitung dari waktu diterima · WIB</p>
            </div>
        </section>
    );
}
