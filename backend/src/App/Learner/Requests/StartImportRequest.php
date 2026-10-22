<?php

declare(strict_types=1);

namespace App\Learner\Requests;

use Domain\Import\Data\StartImportData;
use Domain\Import\ValueObjects\PageRange;
use Domain\Shared\Enums\Module;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use LogicException;

/**
 * Multipart form: `file`, `title`, `module`, `questionPages[from|to]`, optional `answerPages[from|to]`.
 * The page and size limits of ADR-0012 are checked again by StartImport.
 */
final class StartImportRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimetypes:application/pdf', 'max:'.Config::integer('import.max_file_kilobytes')],
            'title' => ['required', 'string', 'max:255'],
            'module' => ['required', Rule::enum(Module::class)],
            'questionPages' => ['required', 'array:from,to'],
            'questionPages.from' => ['required', 'integer', 'min:1'],
            'questionPages.to' => ['required', 'integer', 'gte:questionPages.from'],
            'answerPages' => ['nullable', 'array:from,to'],
            'answerPages.from' => ['required_with:answerPages', 'integer', 'min:1'],
            'answerPages.to' => ['required_with:answerPages', 'integer', 'gte:answerPages.from'],
        ];
    }

    public function toData(int $learnerId): StartImportData
    {
        $file = $this->file('file');
        if (! $file instanceof UploadedFile) {
            throw new LogicException('The file is validated before the request is turned into data.');
        }

        return new StartImportData(
            learnerId: $learnerId,
            title: $this->string('title')->toString(),
            module: Module::from($this->string('module')->toString()),
            filePath: $file->getPathname(),
            originalName: $file->getClientOriginalName(),
            questionPages: $this->pageRange('questionPages'),
            answerPages: $this->filled('answerPages') ? $this->pageRange('answerPages') : null,
        );
    }

    private function pageRange(string $key): PageRange
    {
        return new PageRange($this->integer("{$key}.from"), $this->integer("{$key}.to"));
    }
}
