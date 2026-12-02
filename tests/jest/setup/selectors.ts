/**
 * jsdom 20's selector engine (nwsapi) throws on a :not() nested in :is(),
 * which browsers support. TUI's Tooltip (≥0.2.45) checks whether its
 * trigger's popup is open with one such selector, through the trigger's
 * matches() and querySelector(), so every hovered or focused IconButton threw
 * in Jest.
 *
 * This rewrites that one selector to the equivalent selector list, on
 * Element's matches() and querySelector() only (what Tooltip calls). Any other
 * selector or call passes through untouched. Remove this once TUI flattens
 * the selector, or Jest's jsdom no longer uses nwsapi.
 *
 * @see node_modules/@tangible/ui/components/Tooltip/Tooltip.js (OPEN_POPUP_TRIGGER)
 */
const rewrites = new Map<unknown, string>([
  [
    '[aria-expanded="true"]:is([aria-haspopup]:not([aria-haspopup="false"]), [role="combobox"])',
    '[aria-expanded="true"][aria-haspopup]:not([aria-haspopup="false"]), [aria-expanded="true"][role="combobox"]',
  ],
])

for (const method of ['matches', 'querySelector'] as const) {
  const original = Element.prototype[method] as (...args: unknown[]) => unknown
  ;(Element.prototype as any)[method] = function (this: Element, ...args: unknown[]) {
    if (args.length && rewrites.has(args[0])) args[0] = rewrites.get(args[0])
    return original.apply(this, args)
  }
}
