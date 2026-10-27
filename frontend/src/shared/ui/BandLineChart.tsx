import { useState } from 'react'
import { BAND_CHART_BOX as box, bandDomain, bandTicks, xFor, yFor } from '@/shared/lib/bandChart'
import { formatDateTime } from '@/shared/lib/format'

export interface BandChartPoint {
  id: number
  band: number
  /** ISO 8601 time of the point. */
  at: string
  /** Extra line in the tooltip and the table, e.g. "30/40 câu". */
  detail?: string
}

interface BandLineChartProps {
  title: string
  description: string
  /** Accessible name of the plot, e.g. "Biểu đồ band Reading". */
  label: string
  /** Header of the detail column in the table view, when points have details. */
  detailLabel?: string
  points: BandChartPoint[]
}

/**
 * A band over time (SPEC US-50 AC4, US-42). One series, so no legend; the latest value is
 * labelled at the end, the rest show on hover / focus and in the table view.
 */
export function BandLineChart({
  title,
  description,
  label,
  detailLabel,
  points,
}: BandLineChartProps) {
  const [active, setActive] = useState<number | null>(null)
  const domain = bandDomain(points.map((point) => point.band))
  const ticks = bandTicks(domain)
  const coords = points.map((point, index) => ({
    point,
    x: xFor(index, points.length),
    y: yFor(point.band, domain),
  }))
  const path = coords
    .map(({ x, y }, index) => `${index === 0 ? 'M' : 'L'}${String(x)},${String(y)}`)
    .join(' ')
  const last = coords.at(-1)
  const shown = active === null ? null : coords[active]

  return (
    <figure className="flex flex-col gap-3">
      <figcaption>
        <span className="block text-base font-semibold text-slate-900">{title}</span>
        <span className="block text-sm text-slate-600">{description}</span>
      </figcaption>

      <div className="relative">
        <svg
          viewBox={`0 0 ${String(box.width)} ${String(box.height)}`}
          className="h-auto w-full overflow-visible"
          role="group"
          aria-label={label}
        >
          {ticks.map((tick) => (
            <g key={tick} aria-hidden="true">
              <line
                x1={box.left}
                x2={box.width - box.right}
                y1={yFor(tick, domain)}
                y2={yFor(tick, domain)}
                className="stroke-slate-200"
                strokeWidth={1}
              />
              <text
                x={box.left - 8}
                y={yFor(tick, domain)}
                textAnchor="end"
                dominantBaseline="middle"
                className="fill-slate-500 text-[11px] tabular-nums"
              >
                {tick}
              </text>
            </g>
          ))}

          {coords.length > 1 && (
            <path
              d={path}
              fill="none"
              className="stroke-brand-600"
              strokeWidth={2}
              strokeLinejoin="round"
              strokeLinecap="round"
              aria-hidden="true"
            />
          )}

          {coords.map(({ point, x, y }, index) => (
            <g key={point.id}>
              <circle
                cx={x}
                cy={y}
                r={4}
                className="fill-brand-600 stroke-white"
                strokeWidth={2}
                aria-hidden="true"
              />
              {/* A hit target larger than the dot, reachable by keyboard too. */}
              <circle
                cx={x}
                cy={y}
                r={12}
                fill="transparent"
                tabIndex={0}
                role="img"
                aria-label={[
                  `${formatDateTime(point.at)}: band ${point.band.toFixed(1)}`,
                  point.detail,
                ]
                  .filter(Boolean)
                  .join(', ')}
                className="cursor-pointer outline-none focus-visible:stroke-brand-600"
                strokeWidth={2}
                onMouseEnter={() => {
                  setActive(index)
                }}
                onMouseLeave={() => {
                  setActive(null)
                }}
                onFocus={() => {
                  setActive(index)
                }}
                onBlur={() => {
                  setActive(null)
                }}
              />
            </g>
          ))}

          {last !== undefined && (
            <text
              x={last.x + 10}
              y={last.y}
              dominantBaseline="middle"
              className="fill-slate-900 text-[12px] font-semibold tabular-nums"
              aria-hidden="true"
            >
              {last.point.band.toFixed(1)}
            </text>
          )}
        </svg>

        {shown !== null && shown !== undefined && (
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -translate-x-1/2 -translate-y-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs shadow-md"
            style={{
              left: `${String((shown.x / box.width) * 100)}%`,
              top: `${String((shown.y / box.height) * 100 - 4)}%`,
            }}
          >
            <p className="font-semibold text-slate-900">Band {shown.point.band.toFixed(1)}</p>
            <p className="text-slate-600">
              {[shown.point.detail, formatDateTime(shown.point.at)].filter(Boolean).join(' · ')}
            </p>
          </div>
        )}
      </div>

      <details className="text-sm">
        <summary className="cursor-pointer text-brand-700">Xem dạng bảng</summary>
        <table className="mt-2 w-full text-left">
          <caption className="sr-only">{title}</caption>
          <thead className="text-slate-600">
            <tr>
              <th scope="col" className="py-1 font-medium">
                Ngày
              </th>
              {detailLabel !== undefined && (
                <th scope="col" className="py-1 text-right font-medium">
                  {detailLabel}
                </th>
              )}
              <th scope="col" className="py-1 text-right font-medium">
                Band
              </th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {points.map((point) => (
              <tr key={point.id}>
                <td className="py-1">{formatDateTime(point.at)}</td>
                {detailLabel !== undefined && (
                  <td className="py-1 text-right tabular-nums">{point.detail}</td>
                )}
                <td className="py-1 text-right tabular-nums">{point.band.toFixed(1)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </details>
    </figure>
  )
}
