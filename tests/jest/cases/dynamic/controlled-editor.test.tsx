import { render, act, fireEvent } from '@testing-library/react'

import { useProseMirrorEditor } from '../../../../assets/src/prosemirror/dynamic-text/use-prosemirror-editor'

/**
 * The editor is controlled: every edit is emitted through onChange, and the host renders it back
 * as `value`. Typing fast, a render can arrive carrying an OLDER value than the editor has already
 * emitted. While focused, that value is parked for blur rather than clobbering the edit. Once the
 * host catches up (a render whose value is the last one emitted), the parked value is stale and
 * must be dropped: applied on blur, it wrote the older text back, so "View certificate" became
 * "View certi" the moment the field lost focus.
 */
function Harness({ value, onChange, api }: { value: string, onChange: (v: string) => void, api: { current: any } }) {
  const editor = useProseMirrorEditor({
    value,
    onChange,
    getLabel: raw => ({ category: 'test', name: raw }),
    onEditToken: () => {},
    singleLine: true,
  })
  api.current = editor
  return <div ref={ editor.containerRef } />
}

describe('dynamic text editor - controlled value', () => {

  test('a stale value parked while focused is dropped once the host catches up', () => {
    const emitted: string[] = []
    const onChange = (v: string) => { emitted.push(v) }
    const api = { current: null as any }

    const { container, rerender } = render(<Harness value="" onChange={ onChange } api={ api } />)
    const dom = container.querySelector('.ProseMirror') as HTMLElement
    expect(dom).not.toBeNull()

    fireEvent.focus(dom)
    act(() => { api.current.insertDynamicValue('first') })
    act(() => { api.current.insertDynamicValue('second') })
    expect(emitted.length).toBeGreaterThanOrEqual(2)

    const stale  = emitted[0]
    const latest = emitted[emitted.length - 1]
    expect(stale).not.toBe(latest)

    rerender(<Harness value={ stale } onChange={ onChange } api={ api } />)   // a render that lagged
    rerender(<Harness value={ latest } onChange={ onChange } api={ api } />)  // the host catches up

    fireEvent.blur(dom)

    expect(emitted[emitted.length - 1]).toBe(latest)
  })

  test('a newer value from outside, set while focused, still applies on blur', () => {
    const emitted: string[] = []
    const onChange = (v: string) => { emitted.push(v) }
    const api = { current: null as any }

    const { container, rerender } = render(<Harness value="" onChange={ onChange } api={ api } />)
    const dom = container.querySelector('.ProseMirror') as HTMLElement

    fireEvent.focus(dom)
    rerender(<Harness value="Reset from outside" onChange={ onChange } api={ api } />)
    fireEvent.blur(dom)

    expect(emitted[emitted.length - 1]).toBe('Reset from outside')
  })
})
