<?php

namespace App\Http\Requests;

class UpdateEmailReportRequest extends StoreEmailReportRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('email_reports.edit') ?? false;
    }
}
