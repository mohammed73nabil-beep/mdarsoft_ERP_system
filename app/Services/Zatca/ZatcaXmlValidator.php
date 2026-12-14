<?php

namespace App\Services\Zatca;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;

class ZatcaXmlValidator
{
    private const SUPPLIER_SCHEMES = ['CRN', 'MOM', 'MLS', '700', 'SAG', 'OTH'];
    private const BUYER_SCHEMES = ['TIN', 'CRN', 'MOM', 'MLS', '700', 'SAG', 'NAT', 'GCC', 'IQA', 'PAS', 'OTH'];

    private const ZERO_RATE_EXEMPTION_CODES = [
        'VATEX-SA-32',
        'VATEX-SA-33',
        'VATEX-SA-34-1',
        'VATEX-SA-34-2',
        'VATEX-SA-34-3',
        'VATEX-SA-34-4',
        'VATEX-SA-34-5',
        'VATEX-SA-35',
        'VATEX-SA-36',
        'VATEX-SA-EDU',
        'VATEX-SA-HEA',
        'VATEX-SA-MLTRY',
    ];

    private const EXEMPT_EXEMPTION_CODES = [
        'VATEX-SA-29',
        'VATEX-SA-29-7',
        'VATEX-SA-30',
    ];

    // Strict OASIS UBL 2.1 Invoice-2.xsd root child sequence rank
    private const UBL_INVOICE_CHILD_ORDER = [
        'UBLExtensions'               => 1,
        'ProfileID'                   => 2,
        'ID'                          => 3,
        'UUID'                        => 4,
        'IssueDate'                   => 5,
        'IssueTime'                   => 6,
        'InvoiceTypeCode'             => 7,
        'Note'                        => 8,
        'DocumentCurrencyCode'        => 9,
        'TaxCurrencyCode'             => 10,
        'BillingReference'            => 11,
        'AdditionalDocumentReference' => 12,
        'Signature'                   => 13,
        'AccountingSupplierParty'     => 14,
        'AccountingCustomerParty'     => 15,
        'Delivery'                    => 16,
        'PaymentMeans'                => 17,
        'AllowanceCharge'             => 18,
        'TaxTotal'                    => 19,
        'LegalMonetaryTotal'          => 20,
        'InvoiceLine'                 => 21,
    ];

    /**
     * Validate a ZATCA UBL 2.1 XML document against UBL 2.1 XSD structural rules
     * and ZATCA Schematron Business Rules (BR-*, BR-CO-*, BR-KSA-*, BR-S/Z/E/O-*).
     *
     * @return array{valid: bool, errors: array<int, string>, warnings: array<int, string>}
     */
    public function validate(string $xml, bool $requireSignatureAndQr = false): array
    {
        $errors = [];
        $warnings = [];

        if (trim($xml) === '') {
            return ['valid' => false, 'errors' => ['XML-EMPTY: محتوى XML فارغ.'], 'warnings' => []];
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $dom = new DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadXML($xml, LIBXML_NONET);
        $xmlParseErrors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (! $loaded || ! $dom->documentElement) {
            foreach ($xmlParseErrors as $err) {
                $errors[] = 'XML-PARSE: ' . trim($err->message);
            }

            return ['valid' => false, 'errors' => $errors ?: ['XML-PARSE: فشل تحليل مستند XML.'], 'warnings' => []];
        }

        $root = $dom->documentElement;
        if ($root->localName !== 'Invoice' || $root->namespaceURI !== ZatcaUblXmlBuilder::NS_INVOICE) {
            $errors[] = 'UBL-SCHEMA-01: العنصر الجذر يجب أن يكون <Invoice> ضمن نطاق UBL 2.1 Invoice-2.';

            return ['valid' => false, 'errors' => $errors, 'warnings' => []];
        }

        // 1. Validate UBL 2.1 XSD strict element sequence order on <Invoice>
        $this->validateRootChildOrder($root, $errors);

        $xp = $this->createXPath($dom);

        // 2. Core Header & Identification Rules
        $profileId = $this->val($xp, '/ubl:Invoice/cbc:ProfileID');
        if ($profileId !== 'reporting:1.0') {
            $errors[] = 'BR-KSA-01: قيمة cbc:ProfileID يجب أن تكون reporting:1.0.';
        }

        $invoiceId = $this->val($xp, '/ubl:Invoice/cbc:ID');
        if ($invoiceId === '') {
            $errors[] = 'BR-02: رقم الفاتورة (cbc:ID) إلزامي.';
        }

        $uuid = $this->val($xp, '/ubl:Invoice/cbc:UUID');
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid)) {
            $errors[] = 'BR-KSA-03: معرف الفاتورة العالمي (cbc:UUID) غير مطابق لصيغة RFC 4122.';
        }

        $issueDate = $this->val($xp, '/ubl:Invoice/cbc:IssueDate');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $issueDate)) {
            $errors[] = 'BR-03: تاريخ الإصدار (cbc:IssueDate) يجب أن يكون بصيغة YYYY-MM-DD.';
        }

        $issueTime = $this->val($xp, '/ubl:Invoice/cbc:IssueTime');
        if (! preg_match('/^\d{2}:\d{2}:\d{2}(?:Z)?$/', $issueTime)) {
            $errors[] = 'BR-KSA-70: وقت الإصدار (cbc:IssueTime) يجب أن يكون بصيغة HH:MM:SS.';
        }

        $typeCode = $this->val($xp, '/ubl:Invoice/cbc:InvoiceTypeCode');
        $typeSubcode = $this->val($xp, '/ubl:Invoice/cbc:InvoiceTypeCode/@name');
        if (! in_array($typeCode, ZatcaInvoiceDataMapper::ALLOWED_TYPE_CODES, true)) {
            $errors[] = "BR-KSA-06: كود نوع الفاتورة ({$typeCode}) غير مدعوم؛ القيم المعتمدة 388، 381، 383.";
        }
        if (! preg_match('/^0[12][01]{5}$/', $typeSubcode)) {
            $errors[] = "BR-KSA-07: خاصية name في InvoiceTypeCode ({$typeSubcode}) يجب أن تتكون من 7 خانات تبدأ بـ 01 أو 02.";
        }

        $isStandard = str_starts_with($typeSubcode, '01');
        $isSimplified = str_starts_with($typeSubcode, '02');

        $docCurrency = $this->val($xp, '/ubl:Invoice/cbc:DocumentCurrencyCode');
        $taxCurrency = $this->val($xp, '/ubl:Invoice/cbc:TaxCurrencyCode');
        if ($docCurrency === '' || ! preg_match('/^[A-Z]{3}$/', $docCurrency)) {
            $errors[] = 'BR-05: عملة المستند (DocumentCurrencyCode) إلزامية بصيغة ISO 4217.';
        }
        if ($taxCurrency !== 'SAR') {
            $errors[] = 'BR-KSA-68: عملة الضريبة (TaxCurrencyCode) يجب أن تكون SAR حصراً.';
        }

        // 3. ICV & PIH Rules
        $icv = $this->val($xp, "/ubl:Invoice/cac:AdditionalDocumentReference[cbc:ID='ICV']/cbc:UUID");
        if (! preg_match('/^[1-9]\d*$/', $icv)) {
            $errors[] = 'BR-KSA-33: عداد الفاتورة (ICV) إلزامي ويجب أن يكون عدداً صحيحاً موجباً.';
        }

        $pih = $this->val($xp, "/ubl:Invoice/cac:AdditionalDocumentReference[cbc:ID='PIH']/cac:Attachment/cbc:EmbeddedDocumentBinaryObject");
        if ($pih === '' || base64_decode($pih, true) === false) {
            $errors[] = 'BR-KSA-26: تجزئة الفاتورة السابقة (PIH) إلزامية ويجب أن تكون بصيغة Base64 صالحة.';
        }

        // 4. Credit / Debit Note Specific Rules (381 & 383)
        if (in_array($typeCode, ['381', '383'], true)) {
            $billingRef = $this->val($xp, '/ubl:Invoice/cac:BillingReference/cac:InvoiceDocumentReference/cbc:ID');
            if ($billingRef === '') {
                $errors[] = 'BR-KSA-56: الإشعار الدائن (381) والمدين (383) يتطلبان مرجع الفاتورة الأصلية (cac:BillingReference).';
            }

            $instructionNote = $this->val($xp, '/ubl:Invoice/cac:PaymentMeans/cbc:InstructionNote');
            if ($instructionNote === '') {
                $errors[] = 'BR-KSA-17: الإشعار الدائن (381) والمدين (383) يتطلبان ذكر سبب الإصدار في (cac:PaymentMeans/cbc:InstructionNote).';
            }
        }

        // 5. Supplier Party Validation
        $this->validateSupplier($xp, $errors);

        // 6. Customer Party & Delivery Rules (Standard vs Simplified)
        $this->validateCustomerAndDelivery($xp, $isStandard, $typeCode, $typeSubcode, $errors);

        // 7. Lines, Allowances/Charges, VAT Categories (S/Z/E/O), and Monetary Totals
        $this->validateLinesTaxesAndMonetaryTotals($xp, $errors);

        // 8. Signature & QR validation when validating signed XML
        if ($requireSignatureAndQr || ($isSimplified && $requireSignatureAndQr)) {
            $qr = $this->val($xp, "/ubl:Invoice/cac:AdditionalDocumentReference[cbc:ID='QR']/cac:Attachment/cbc:EmbeddedDocumentBinaryObject");
            if ($qr === '') {
                $errors[] = 'BR-KSA-27: رمز الاستجابة السريعة (QR) إلزامي في المستند الموقع.';
            }

            $sigNode = $xp->query('/ubl:Invoice/ext:UBLExtensions//ds:SignatureValue');
            if (! $sigNode || $sigNode->length === 0 || trim((string) $sigNode->item(0)?->textContent) === '') {
                $errors[] = 'BR-KSA-28: التوقيع الرقمي XAdES (ds:SignatureValue) مفقود في المستند الموقع.';
            }
        }

        return [
            'valid'    => empty($errors),
            'errors'   => $errors,
            'warnings' => $warnings,
        ];
    }

    public function assertValid(string $xml, bool $requireSignatureAndQr = false): void
    {
        $result = $this->validate($xml, $requireSignatureAndQr);
        if (! $result['valid']) {
            throw new InvalidArgumentException(
                'فشل التحقق من مطابقة XML لقواعد ZATCA: ' . implode(' | ', $result['errors'])
            );
        }
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function validateRootChildOrder(DOMElement $root, array &$errors): void
    {
        $lastRank = 0;
        $lastName = '';

        foreach ($root->childNodes as $child) {
            if (! ($child instanceof DOMElement)) {
                continue;
            }
            $name = $child->localName;
            if (! isset(self::UBL_INVOICE_CHILD_ORDER[$name])) {
                $errors[] = "UBL-SCHEMA-02: عنصر غير معروف تحت <Invoice>: [{$name}].";
                continue;
            }
            $rank = self::UBL_INVOICE_CHILD_ORDER[$name];
            if ($rank < $lastRank) {
                $errors[] = "UBL-SCHEMA-03: ترتيب عنصر [{$name}] مخالف لمخطط UBL 2.1 XSD (جاء بعد [{$lastName}]).";
            }
            $lastRank = $rank;
            $lastName = $name;
        }
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function validateSupplier(DOMXPath $xp, array &$errors): void
    {
        $base = '/ubl:Invoice/cac:AccountingSupplierParty/cac:Party';

        $regName = $this->val($xp, "{$base}/cac:PartyLegalEntity/cbc:RegistrationName");
        if ($regName === '') {
            $errors[] = 'BR-06: اسم البائع القانوني (RegistrationName) إلزامي.';
        }

        $vat = $this->val($xp, "{$base}/cac:PartyTaxScheme/cbc:CompanyID");
        if (! preg_match('/^3\d{13}3$/', $vat)) {
            $errors[] = 'BR-KSA-39: الرقم الضريبي للبائع يجب أن يتكون من 15 رقماً ويبدأ وينتهي بـ 3.';
        }

        $partyId = $this->val($xp, "{$base}/cac:PartyIdentification/cbc:ID");
        $scheme = $this->val($xp, "{$base}/cac:PartyIdentification/cbc:ID/@schemeID");
        if ($partyId === '' || ! in_array($scheme, self::SUPPLIER_SCHEMES, true)) {
            $errors[] = 'BR-KSA-08: معرف البائع الإضافي (CRN/MOM/MLS/700/SAG/OTH) إلزامي.';
        }

        $street = $this->val($xp, "{$base}/cac:PostalAddress/cbc:StreetName");
        $building = $this->val($xp, "{$base}/cac:PostalAddress/cbc:BuildingNumber");
        $subdiv = $this->val($xp, "{$base}/cac:PostalAddress/cbc:CitySubdivisionName");
        $city = $this->val($xp, "{$base}/cac:PostalAddress/cbc:CityName");
        $postal = $this->val($xp, "{$base}/cac:PostalAddress/cbc:PostalZone");
        $country = $this->val($xp, "{$base}/cac:PostalAddress/cac:Country/cbc:IdentificationCode");

        if ($street === '' || $subdiv === '' || $city === '' || $country !== 'SA') {
            $errors[] = 'BR-KSA-09: عنوان البائع الوطني (الشارع، الحي، المدينة، الدولة SA) إلزامي.';
        }
        if (! preg_match('/^\d{4}$/', $building)) {
            $errors[] = 'BR-KSA-37: رقم مبنى البائع (BuildingNumber) يجب أن يتكون من 4 أرقام.';
        }
        if (! preg_match('/^\d{5}$/', $postal)) {
            $errors[] = 'BR-KSA-64: الرمز البريدي للبائع (PostalZone) يجب أن يتكون من 5 أرقام.';
        }
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function validateCustomerAndDelivery(
        DOMXPath $xp,
        bool $isStandard,
        string $typeCode,
        string $typeSubcode,
        array &$errors,
    ): void {
        $acpNodes = $xp->query('/ubl:Invoice/cac:AccountingCustomerParty');
        if (! $acpNodes || $acpNodes->length === 0) {
            $errors[] = 'UBL-SCHEMA-04: العنصر cac:AccountingCustomerParty إلزامي في UBL 2.1.';

            return;
        }

        if (! $isStandard) {
            // Simplified (02...): buyer address and ID are optional for walk-in B2C
            return;
        }

        // Standard (01...): Delivery date mandatory for 388 Tax Invoice (BR-KSA-15)
        if ($typeCode === '388') {
            $deliveryDate = $this->val($xp, '/ubl:Invoice/cac:Delivery/cbc:ActualDeliveryDate');
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $deliveryDate)) {
                $errors[] = 'BR-KSA-15: الفاتورة الضريبية القياسية (388) تتطلب تاريخ التوريد الفعلي (cac:Delivery/cbc:ActualDeliveryDate).';
            }
        }

        $base = '/ubl:Invoice/cac:AccountingCustomerParty/cac:Party';
        $buyerName = $this->val($xp, "{$base}/cac:PartyLegalEntity/cbc:RegistrationName");
        if ($buyerName === '') {
            $errors[] = 'BR-07: اسم المشتري (RegistrationName) إلزامي في الفاتورة القياسية.';
        }

        $buyerCountry = $this->val($xp, "{$base}/cac:PostalAddress/cac:Country/cbc:IdentificationCode");
        $buyerStreet = $this->val($xp, "{$base}/cac:PostalAddress/cbc:StreetName");
        $buyerCity = $this->val($xp, "{$base}/cac:PostalAddress/cbc:CityName");

        if ($buyerCountry === '' || $buyerStreet === '' || $buyerCity === '') {
            $errors[] = 'BR-KSA-10: عنوان المشتري (الشارع، المدينة، الدولة) إلزامي في الفاتورة القياسية.';
        }

        if ($buyerCountry === 'SA') {
            $buyerBuilding = $this->val($xp, "{$base}/cac:PostalAddress/cbc:BuildingNumber");
            $buyerSubdiv = $this->val($xp, "{$base}/cac:PostalAddress/cbc:CitySubdivisionName");
            $buyerPostal = $this->val($xp, "{$base}/cac:PostalAddress/cbc:PostalZone");

            if (! preg_match('/^\d{4}$/', $buyerBuilding) || $buyerSubdiv === '' || ! preg_match('/^\d{5}$/', $buyerPostal)) {
                $errors[] = 'BR-KSA-63: عنوان المشتري المحلي في الفاتورة القياسية يتطلب رقم مبنى من 4 أرقام، الحي، ورمزاً بريدياً من 5 أرقام.';
            }
        }

        $buyerVat = $this->val($xp, "{$base}/cac:PartyTaxScheme/cbc:CompanyID");
        $buyerId = $this->val($xp, "{$base}/cac:PartyIdentification/cbc:ID");
        $buyerScheme = $this->val($xp, "{$base}/cac:PartyIdentification/cbc:ID/@schemeID");
        $isExport = isset($typeSubcode[4]) && $typeSubcode[4] === '1';

        if ($buyerVat !== '') {
            if (! $isExport && ! preg_match('/^3\d{13}3$/', $buyerVat)) {
                $errors[] = 'BR-KSA-40: الرقم الضريبي للمشتري يجب أن يتكون من 15 رقماً ويبدأ وينتهي بـ 3.';
            }
        } elseif ($buyerId === '' || ! in_array($buyerScheme, self::BUYER_SCHEMES, true)) {
            $errors[] = 'BR-KSA-14: الفاتورة القياسية تتطلب إما الرقم الضريبي للمشتري أو معرف هوية معتمد (CRN/TIN/NAT/IQA/...).';
        }
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function validateLinesTaxesAndMonetaryTotals(DOMXPath $xp, array &$errors): void
    {
        $lineNodes = $xp->query('/ubl:Invoice/cac:InvoiceLine');
        if (! $lineNodes || $lineNodes->length === 0) {
            $errors[] = 'BR-16: يجب أن تحتوي الفاتورة على بند واحد (cac:InvoiceLine) على الأقل.';

            return;
        }

        $sumLineExt = '0.00';
        $observedCategories = [];

        foreach ($lineNodes as $idx => $lineNode) {
            $lineNo = $idx + 1;
            $qty = $this->val($xp, 'cbc:InvoicedQuantity', $lineNode);
            $unitCode = $this->val($xp, 'cbc:InvoicedQuantity/@unitCode', $lineNode);
            $lineExt = $this->val($xp, 'cbc:LineExtensionAmount', $lineNode);
            $itemName = $this->val($xp, 'cac:Item/cbc:Name', $lineNode);
            $cat = $this->val($xp, 'cac:Item/cac:ClassifiedTaxCategory/cbc:ID', $lineNode);
            $percent = $this->val($xp, 'cac:Item/cac:ClassifiedTaxCategory/cbc:Percent', $lineNode);
            $priceAmt = $this->val($xp, 'cac:Price/cbc:PriceAmount', $lineNode);
            $baseQty = $this->val($xp, 'cac:Price/cbc:BaseQuantity', $lineNode) ?: '1';
            $lineVat = $this->val($xp, 'cac:TaxTotal/cbc:TaxAmount', $lineNode);
            $lineRound = $this->val($xp, 'cac:TaxTotal/cbc:RoundingAmount', $lineNode);

            if ($itemName === '') {
                $errors[] = "BR-25: اسم الصنف مفقود في السطر رقم {$lineNo}.";
            }
            if ($unitCode === '') {
                $errors[] = "BR-23: رمز وحدة القياس (unitCode) مفقود في السطر رقم {$lineNo}.";
            }
            if (! is_numeric($qty) || bccomp($qty, '0', 4) <= 0) {
                $errors[] = "BR-22: الكمية في السطر رقم {$lineNo} يجب أن تكون أكبر من الصفر.";
            }
            if (! in_array($cat, ZatcaInvoiceDataMapper::ALLOWED_VAT_CATEGORIES, true)) {
                $errors[] = "BR-KSA-18: فئة الضريبة [{$cat}] في السطر {$lineNo} غير صالحة (المسموح: S, Z, E, O).";
            } else {
                $observedCategories[$cat] = true;
            }

            $lineAllow = $this->sumNodeAmounts($xp, "cac:AllowanceCharge[cbc:ChargeIndicator='false']/cbc:Amount", $lineNode);
            $lineCharge = $this->sumNodeAmounts($xp, "cac:AllowanceCharge[cbc:ChargeIndicator='true']/cbc:Amount", $lineNode);

            if (is_numeric($priceAmt) && is_numeric($qty) && is_numeric($baseQty) && bccomp($baseQty, '0', 4) > 0 && is_numeric($lineExt)) {
                $expectedExt = $this->round2(bcadd(bcsub(bcdiv(bcmul($priceAmt, $qty, 6), $baseQty, 6), $lineAllow, 6), $lineCharge, 6));
                if (bccomp($expectedExt, $this->round2($lineExt), 2) !== 0) {
                    $errors[] = "BR-KSA-EN16931-11: صافي السطر {$lineNo} ({$lineExt}) لا يطابق المعادلة ({$expectedExt}).";
                }
            }

            if (is_numeric($lineExt) && is_numeric($percent)) {
                $expectedLineVat = $this->round2(bcdiv(bcmul($lineExt, $percent, 6), '100', 6));
                if ($lineVat === '' || bccomp($expectedLineVat, $this->round2($lineVat), 2) !== 0) {
                    $errors[] = "BR-KSA-50: ضريبة السطر {$lineNo} ({$lineVat}) لا تطابق النسبة المحسوبة ({$expectedLineVat}).";
                }
                $expectedRound = bcadd($this->round2($lineExt), $expectedLineVat, 2);
                if ($lineRound === '' || bccomp($expectedRound, $this->round2($lineRound), 2) !== 0) {
                    $errors[] = "BR-KSA-51: إجمالي السطر شامل الضريبة RoundingAmount في السطر {$lineNo} ({$lineRound}) لا يساوي ({$expectedRound}).";
                }
                $sumLineExt = bcadd($sumLineExt, $this->round2($lineExt), 2);
            }
        }

        // BR-O-11 / BR-O-12: Category 'O' cannot be mixed with S, Z, or E in the same invoice
        if (isset($observedCategories['O']) && count($observedCategories) > 1) {
            $errors[] = 'BR-O-11: لا يجوز دمج فئة خارج نطاق الضريبة (O) مع فئات ضريبية أخرى (S/Z/E) في نفس الفاتورة.';
        }

        // Document-level Allowance / Charge sums
        $docAllowSum = $this->sumNodeAmounts($xp, "/ubl:Invoice/cac:AllowanceCharge[cbc:ChargeIndicator='false']/cbc:Amount");
        $docChargeSum = $this->sumNodeAmounts($xp, "/ubl:Invoice/cac:AllowanceCharge[cbc:ChargeIndicator='true']/cbc:Amount");

        // Validate the two TaxTotal elements
        $taxTotalNodes = $xp->query('/ubl:Invoice/cac:TaxTotal');
        if (! $taxTotalNodes || $taxTotalNodes->length !== 2) {
            $errors[] = 'BR-KSA-52: يجب وجود عنصرين من cac:TaxTotal على مستوى الفاتورة (أحدهما لعملة الضريبة والآخر بالتفصيل الفرعي).';
        } else {
            $taxTotal1 = $this->round2($this->val($xp, 'cbc:TaxAmount', $taxTotalNodes->item(0)));
            $taxTotal2 = $this->round2($this->val($xp, 'cbc:TaxAmount', $taxTotalNodes->item(1)));

            if (bccomp($taxTotal1, $taxTotal2, 2) !== 0) {
                $errors[] = "BR-KSA-53: إجمالي الضريبة في العنصرين غير متطابق ({$taxTotal1} مقابل {$taxTotal2}).";
            }

            $subNodes = $xp->query('cac:TaxSubtotal', $taxTotalNodes->item(1));
            $sumSubTax = '0.00';

            if (! $subNodes || $subNodes->length === 0) {
                $errors[] = 'BR-CO-18: يجب وجود عنصر cac:TaxSubtotal واحد على الأقل داخل العنصر الثاني من cac:TaxTotal.';
            } else {
                foreach ($subNodes as $subNode) {
                    $subTaxable = $this->round2($this->val($xp, 'cbc:TaxableAmount', $subNode));
                    $subTax = $this->round2($this->val($xp, 'cbc:TaxAmount', $subNode));
                    $subCat = $this->val($xp, 'cac:TaxCategory/cbc:ID', $subNode);
                    $subPercent = $this->round2($this->val($xp, 'cac:TaxCategory/cbc:Percent', $subNode));
                    $exCode = $this->val($xp, 'cac:TaxCategory/cbc:TaxExemptionReasonCode', $subNode);
                    $exReason = $this->val($xp, 'cac:TaxCategory/cbc:TaxExemptionReason', $subNode);

                    $sumSubTax = bcadd($sumSubTax, $subTax, 2);

                    $expectedSubTax = $this->round2(bcdiv(bcmul($subTaxable, $subPercent, 6), '100', 6));
                    if (bccomp($expectedSubTax, $subTax, 2) !== 0) {
                        $errors[] = "BR-S-09: مبلغ الضريبة الفرعي ({$subTax}) للفئة [{$subCat}] لا يساوي ({$expectedSubTax}).";
                    }

                    $this->validateTaxCategoryRules($subCat, $subPercent, $subTax, $exCode, $exReason, $errors);
                }

                if (bccomp($sumSubTax, $taxTotal2, 2) !== 0) {
                    $errors[] = "BR-CO-14: مجموع الضرائب الفرعية ({$sumSubTax}) لا يساوي إجمالي الضريبة ({$taxTotal2}).";
                }
            }
        }

        // LegalMonetaryTotal cross-checks
        $lmtBase = '/ubl:Invoice/cac:LegalMonetaryTotal';
        $lmtLineExt = $this->round2($this->val($xp, "{$lmtBase}/cbc:LineExtensionAmount"));
        $lmtTaxExcl = $this->round2($this->val($xp, "{$lmtBase}/cbc:TaxExclusiveAmount"));
        $lmtTaxIncl = $this->round2($this->val($xp, "{$lmtBase}/cbc:TaxInclusiveAmount"));
        $lmtAllow = $this->round2($this->val($xp, "{$lmtBase}/cbc:AllowanceTotalAmount") ?: '0.00');
        $lmtCharge = $this->round2($this->val($xp, "{$lmtBase}/cbc:ChargeTotalAmount") ?: '0.00');
        $lmtPrepaid = $this->round2($this->val($xp, "{$lmtBase}/cbc:PrepaidAmount") ?: '0.00');
        $lmtPayable = $this->round2($this->val($xp, "{$lmtBase}/cbc:PayableAmount"));
        $docTaxTotal = $this->round2($this->val($xp, '/ubl:Invoice/cac:TaxTotal[2]/cbc:TaxAmount') ?: '0.00');

        if (bccomp($lmtLineExt, $sumLineExt, 2) !== 0) {
            $errors[] = "BR-CO-10: LineExtensionAmount ({$lmtLineExt}) لا يساوي مجموع صافي البنود ({$sumLineExt}).";
        }
        if (bccomp($lmtAllow, $docAllowSum, 2) !== 0) {
            $errors[] = "BR-CO-11: AllowanceTotalAmount ({$lmtAllow}) لا يساوي مجموع خصومات الرأس ({$docAllowSum}).";
        }
        if (bccomp($lmtCharge, $docChargeSum, 2) !== 0) {
            $errors[] = "BR-CO-12: ChargeTotalAmount ({$lmtCharge}) لا يساوي مجموع رسوم الرأس ({$docChargeSum}).";
        }

        $expectedTaxExcl = bcadd(bcsub($lmtLineExt, $lmtAllow, 2), $lmtCharge, 2);
        if (bccomp($lmtTaxExcl, $expectedTaxExcl, 2) !== 0) {
            $errors[] = "BR-CO-13: TaxExclusiveAmount ({$lmtTaxExcl}) لا يساوي ({$expectedTaxExcl}).";
        }

        $expectedTaxIncl = bcadd($lmtTaxExcl, $docTaxTotal, 2);
        if (bccomp($lmtTaxIncl, $expectedTaxIncl, 2) !== 0) {
            $errors[] = "BR-CO-15: TaxInclusiveAmount ({$lmtTaxIncl}) لا يساوي ({$expectedTaxIncl}).";
        }

        $expectedPayable = bcsub($lmtTaxIncl, $lmtPrepaid, 2);
        if (bccomp($lmtPayable, $expectedPayable, 2) !== 0) {
            $errors[] = "BR-CO-16: PayableAmount ({$lmtPayable}) لا يساوي ({$expectedPayable}).";
        }
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function validateTaxCategoryRules(
        string $cat,
        string $percent,
        string $taxAmount,
        string $exCode,
        string $exReason,
        array &$errors,
    ): void {
        if ($cat === 'S') {
            if (! in_array($percent, ['15.00', '5.00'], true)) {
                $errors[] = "BR-KSA-DEC-S: الفئة القياسية (S) تتطلب نسبة ضريبة 15.00% (أو 5.00%)، الموجود ({$percent}).";
            }
            if ($exCode !== '' || $exReason !== '') {
                $errors[] = 'BR-S-10: الفئة القياسية (S) لا يجوز أن تحتوي على كود أو سبب إعفاء ضريبي.';
            }

            return;
        }

        if (bccomp($percent, '0.00', 2) !== 0 || bccomp($taxAmount, '0.00', 2) !== 0) {
            $errors[] = "BR-{$cat}-05: الفئة [{$cat}] يجب أن تكون بنسبة 0.00% ومبلغ ضريبة 0.00.";
        }

        if ($exCode === '' || $exReason === '') {
            $errors[] = "BR-{$cat}-10: الفئة [{$cat}] تتطلب إلزامياً كود الإعفاء (TaxExemptionReasonCode) وسبب الإعفاء (TaxExemptionReason).";

            return;
        }

        if ($cat === 'Z' && ! in_array($exCode, self::ZERO_RATE_EXEMPTION_CODES, true)) {
            $errors[] = "BR-KSA-Z-CODE: كود الإعفاء [{$exCode}] غير معتمد لفئة النسبة الصفرية (Z).";
        } elseif ($cat === 'E' && ! in_array($exCode, self::EXEMPT_EXEMPTION_CODES, true)) {
            $errors[] = "BR-KSA-E-CODE: كود الإعفاء [{$exCode}] غير معتمد لفئة المعفاة (E).";
        } elseif ($cat === 'O' && $exCode !== 'VATEX-SA-OOS') {
            $errors[] = "BR-KSA-O-CODE: الفئة خارج النطاق (O) تتطلب الكود الرسمي VATEX-SA-OOS حصراً، الموجود [{$exCode}].";
        }
    }

    private function createXPath(DOMDocument $dom): DOMXPath
    {
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('ubl', ZatcaUblXmlBuilder::NS_INVOICE);
        $xp->registerNamespace('cac', ZatcaUblXmlBuilder::NS_CAC);
        $xp->registerNamespace('cbc', ZatcaUblXmlBuilder::NS_CBC);
        $xp->registerNamespace('ext', ZatcaUblXmlBuilder::NS_EXT);
        $xp->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');

        return $xp;
    }

    private function val(DOMXPath $xp, string $expr, ?\DOMNode $ctx = null): string
    {
        $nodes = $xp->query($expr, $ctx);
        if (! $nodes || $nodes->length === 0) {
            return '';
        }

        return trim((string) $nodes->item(0)?->nodeValue);
    }

    private function sumNodeAmounts(DOMXPath $xp, string $expr, ?\DOMNode $ctx = null): string
    {
        $nodes = $xp->query($expr, $ctx);
        if (! $nodes || $nodes->length === 0) {
            return '0.00';
        }

        $sum = '0.00';
        foreach ($nodes as $node) {
            $val = trim((string) $node->nodeValue);
            if (is_numeric($val)) {
                $sum = bcadd($sum, $this->round2($val), 2);
            }
        }

        return $sum;
    }

    private function round2(string $val): string
    {
        if (! is_numeric($val)) {
            return '0.00';
        }

        return number_format(round((float) $val, 2, PHP_ROUND_HALF_UP), 2, '.', '');
    }
}
