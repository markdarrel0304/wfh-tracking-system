<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAccomplishmentReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->employee !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'accomplishment_report_id' => ['nullable', 'integer', 'exists:accomplishment_reports,id'],
            'daily_task_id' => ['nullable', 'integer', 'exists:daily_tasks,id'],
            'title' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'in:development,documentation,design,testing,meeting,other'],
            'progress_status' => ['nullable', 'string', 'in:completed,in-progress,blocked'],
            'summary' => ['nullable', 'string', 'max:500'],
            'blockers' => ['nullable', 'string', 'max:1000'],
            'next_steps' => ['nullable', 'string', 'max:1000'],
            'submission_action' => ['nullable', 'string', 'in:draft,submit'],
            'attachments' => ['required', 'array', 'min:1', 'max:1'],
            'attachments.*' => ['required', 'file', 'mimes:pdf,doc,docx', 'extensions:pdf,doc,docx', 'min:1', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attachments.required' => 'Upload your completed accomplishment report.',
            'attachments.max' => 'Upload one accomplishment report at a time.',
            'attachments.*.mimes' => 'Your report must be a PDF or Word document.',
            'attachments.*.extensions' => 'Your report must have a .pdf, .doc, or .docx extension.',
            'attachments.*.min' => 'Your report must not be empty.',
            'attachments.*.max' => 'Your report must be 10 MB or smaller.',
        ];
    }
}
