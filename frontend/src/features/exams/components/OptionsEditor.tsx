import { Button } from '@/shared/ui/Button'
import { TextField } from '@/shared/ui/TextField'
import { type Option } from '@/types/api/exams'

interface OptionsEditorProps {
  legend: string
  options: Option[]
  onChange: (options: Option[]) => void
}

/** Choices as label + text rows (A, B, C… or i, ii, iii…). */
export function OptionsEditor({ legend, options, onChange }: OptionsEditorProps) {
  function update(index: number, change: Partial<Option>) {
    onChange(options.map((option, at) => (at === index ? { ...option, ...change } : option)))
  }

  return (
    <fieldset className="flex flex-col gap-2">
      <legend className="mb-1 text-sm font-medium text-slate-700">{legend}</legend>
      {options.length === 0 && <p className="text-sm text-slate-500">Chưa có lựa chọn nào.</p>}
      <ul className="flex flex-col gap-2">
        {options.map((option, index) => (
          // Rows have no id of their own; the position is the identity while editing.
          <li key={index} className="grid grid-cols-[5rem_1fr_auto] items-end gap-2">
            <TextField
              label={`Nhãn lựa chọn ${String(index + 1)}`}
              value={option.label}
              onChange={(event) => {
                update(index, { label: event.target.value })
              }}
            />
            <TextField
              label={`Nội dung lựa chọn ${String(index + 1)}`}
              value={option.text}
              onChange={(event) => {
                update(index, { text: event.target.value })
              }}
            />
            <Button
              variant="ghost"
              size="sm"
              className="mb-1"
              onClick={() => {
                onChange(options.filter((_, at) => at !== index))
              }}
            >
              Xoá<span className="sr-only"> lựa chọn {index + 1}</span>
            </Button>
          </li>
        ))}
      </ul>
      <div>
        <Button
          variant="secondary"
          size="sm"
          onClick={() => {
            onChange([...options, { label: '', text: '' }])
          }}
        >
          Thêm lựa chọn
        </Button>
      </div>
    </fieldset>
  )
}
