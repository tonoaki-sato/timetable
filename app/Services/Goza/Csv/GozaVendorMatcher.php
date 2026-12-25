<?php

namespace App\Services\Goza\Csv;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Collection;

class GozaVendorMatcher
{
    /**
     * @param  Collection<int, Vendor>  $vendors
     */
    public function findBestMatch(
        Collection $vendors,
        string $vendorName,
        ?string $phone,
        string $email,
        string $contactPerson,
    ): ?Vendor {
        $normalizedPhone = $phone !== null ? preg_replace('/\D/', '', $phone) : '';
        $normalizedEmail = mb_strtolower(trim($email), 'UTF-8');
        $normalizedName = mb_strtolower(preg_replace('/\s+/u', '', $vendorName) ?? '', 'UTF-8');

        foreach ($vendors as $vendor) {
            $vEmail = mb_strtolower(trim((string) $vendor->email), 'UTF-8');
            if ($normalizedEmail !== '' && $vEmail !== '' && $normalizedEmail === $vEmail) {
                return $vendor;
            }
        }

        foreach ($vendors as $vendor) {
            $vPhone = preg_replace('/\D/', '', (string) $vendor->contact) ?? '';
            if ($normalizedPhone !== '' && strlen($normalizedPhone) >= 8 && $normalizedPhone === $vPhone) {
                return $vendor;
            }
        }

        foreach ($vendors as $vendor) {
            $vName = mb_strtolower(preg_replace('/\s+/u', '', $vendor->name) ?? '', 'UTF-8');
            if ($normalizedName !== '' && $vName !== '' && $normalizedName === $vName) {
                return $vendor;
            }
        }

        if ($contactPerson !== '') {
            foreach ($vendors as $vendor) {
                if (trim((string) $vendor->contact_person) === $contactPerson && $vendorName !== '' && str_contains($vendor->name, $vendorName)) {
                    return $vendor;
                }
            }
        }

        return null;
    }
}
