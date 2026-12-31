<?php

namespace App\DTOs\Security;

readonly class SecurityCheckItemDTO
{
    /**
     * @param  'pass'|'warn'|'fail'  $status
     */
    public function __construct(
        public string $code,
        public string $label,
        public string $status,
        public string $actual,
        public string $expected,
        public string $remediation,
    ) {}

    /**
     * @return array{
     *     code: string,
     *     label: string,
     *     status: 'pass'|'warn'|'fail',
     *     actual: string,
     *     expected: string,
     *     remediation: string
     * }
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'label' => $this->label,
            'status' => $this->status,
            'actual' => $this->actual,
            'expected' => $this->expected,
            'remediation' => $this->remediation,
        ];
    }
}
