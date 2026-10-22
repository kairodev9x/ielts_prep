import { describe, expect, it } from 'vitest'
import {
  BAND_CHART_BOX,
  bandDomain,
  bandTicks,
  percent,
  xFor,
  yFor,
} from '@/features/profile/bandChart'

describe('band chart geometry', () => {
  it('starts a band under the lowest score and ends at 9', () => {
    expect(bandDomain([6.5, 7])).toEqual([5, 9])
    expect(bandDomain([0.5])).toEqual([0, 9])
    expect(bandTicks([5, 9])).toEqual([5, 6, 7, 8, 9])
  })

  it('maps the domain onto the plot, 9 at the top', () => {
    const domain: [number, number] = [5, 9]
    expect(yFor(9, domain)).toBe(BAND_CHART_BOX.top)
    expect(yFor(5, domain)).toBe(BAND_CHART_BOX.height - BAND_CHART_BOX.bottom)
  })

  it('spreads attempts evenly; one attempt sits in the middle', () => {
    expect(xFor(0, 3)).toBe(BAND_CHART_BOX.left)
    expect(xFor(2, 3)).toBe(BAND_CHART_BOX.width - BAND_CHART_BOX.right)
    expect(xFor(0, 1)).toBe((BAND_CHART_BOX.left + BAND_CHART_BOX.width - BAND_CHART_BOX.right) / 2)
  })

  it('formats a share as a whole percentage', () => {
    expect(percent(0.456)).toBe('46%')
    expect(percent(1)).toBe('100%')
  })
})
