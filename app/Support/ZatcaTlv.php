<?php

namespace App\Support;

class ZatcaTlv
{
    /**
     * بناء كود TLV لمتطلبات الفاتورة الإلكترونية المبسطة (ZATCA) وترميزه بـ Base64
     *
     * @param string $sellerName اسم المنشأة / البائع (Tag 1)
     * @param string $taxNumber الرقم الضريبي 15 رقماً (Tag 2)
     * @param string $invoiceTime وقت الفاتورة بصيغة ISO 8601 (Tag 3)
     * @param string|float $totalAmount إجمالي الفاتورة شاملاً الضريبة (Tag 4)
     * @param string|float $taxAmount مبلغ ضريبة القيمة المضافة (Tag 5)
     * @return string سلسلة Base64 الناتجة
     */
    public static function encode(
        string $sellerName,
        string $taxNumber,
        string $invoiceTime,
        string|float $totalAmount,
        string|float $taxAmount
    ): string {
        $formattedTotal = is_numeric($totalAmount) ? number_format((float) $totalAmount, 2, '.', '') : (string) $totalAmount;
        $formattedTax   = is_numeric($taxAmount) ? number_format((float) $taxAmount, 2, '.', '') : (string) $taxAmount;

        $tlv = self::toTlv(1, $sellerName)
             . self::toTlv(2, $taxNumber)
             . self::toTlv(3, $invoiceTime)
             . self::toTlv(4, $formattedTotal)
             . self::toTlv(5, $formattedTax);

        return base64_encode($tlv);
    }

    /**
     * تحويل حقل واحد إلى صيغة TLV (Tag-Length-Value)
     */
    private static function toTlv(int $tag, string $value): string
    {
        $valBytes = $value;
        $len = strlen($valBytes);

        return chr($tag) . chr($len) . $valBytes;
    }

    /**
     * فك تشفير سلسلة Base64 إلى مصفوفة بالحقول الخمسة للتحقق والاختبار
     *
     * @param string $base64String
     * @return array<int, string> مصفوفة مفتاحها رقم الـ Tag وقيمتها القيمة النصية
     */
    public static function decode(string $base64String): array
    {
        $binary = base64_decode($base64String, true);
        if ($binary === false) {
            throw new \InvalidArgumentException('سلسلة Base64 غير صالحة.');
        }

        $result = [];
        $offset = 0;
        $len = strlen($binary);

        while ($offset < $len) {
            if ($offset + 2 > $len) {
                break;
            }
            $tag = ord($binary[$offset]);
            $length = ord($binary[$offset + 1]);
            $offset += 2;

            $value = substr($binary, $offset, $length);
            $offset += $length;

            $result[$tag] = $value;
        }

        return $result;
    }
}

