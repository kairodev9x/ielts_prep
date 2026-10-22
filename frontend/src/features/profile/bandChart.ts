/** Geometry of the Reading band line chart: plain numbers, tested apart from the SVG. */

export interface ChartBox {
  width: number
  height: number
  top: number
  right: number
  bottom: number
  left: number
}

export const BAND_CHART_BOX: ChartBox = {
  width: 640,
  height: 240,
  top: 16,
  right: 48,
  bottom: 32,
  left: 36,
}

/** Whole bands from a little under the lowest score up to 9, so changes stay visible. */
export function bandDomain(bands: readonly number[]): [number, number] {
  const lowest = bands.length === 0 ? 0 : Math.min(...bands)
  return [Math.max(0, Math.floor(lowest) - 1), 9]
}

export function bandTicks([low, high]: [number, number]): number[] {
  const ticks: number[] = []
  for (let band = low; band <= high; band++) ticks.push(band)
  return ticks
}

export function yFor(
  band: number,
  [low, high]: [number, number],
  box: ChartBox = BAND_CHART_BOX,
): number {
  const plot = box.height - box.top - box.bottom
  return box.top + plot - ((band - low) / (high - low)) * plot
}

/** Attempts are spread evenly in time order; a single one sits in the middle. */
export function xFor(index: number, count: number, box: ChartBox = BAND_CHART_BOX): number {
  const plot = box.width - box.left - box.right
  return count <= 1 ? box.left + plot / 2 : box.left + (index / (count - 1)) * plot
}

/** "45%" from a 0–1 share. */
export function percent(share: number): string {
  return `${String(Math.round(share * 100))}%`
}
