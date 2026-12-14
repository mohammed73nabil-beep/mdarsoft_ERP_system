<?php

namespace App\Services\Zatca;

use DOMDocument;
use DOMElement;

class ZatcaUblXmlBuilder
{
    public const NS_INVOICE = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';
    public const NS_CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    public const NS_CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';
    public const NS_EXT = 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2';

    public const PROFILE_ID = 'reporting:1.0';

    /**
     * Build a deterministic, compact UBL 2.1 XML string conforming strictly to
     * OASIS UBL 2.1 Invoice-2.xsd element ordering and ZATCA Phase 2 XML Implementation Standard.
     *
     * Note: formatOutput is intentionally false so inter-element whitespace never shifts
     * between unsigned hashing and XAdES signature/QR injection.
     */
    public function buildUnsignedXml(ZatcaInvoiceData $data): string
    {
        $dom = $this->buildDom($data);

        return (string) $dom->saveXML();
    }

    public function buildDom(ZatcaInvoiceData $data): DOMDocument
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;

        $root = $dom->createElementNS(self::NS_INVOICE, 'Invoice');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', self::NS_CAC);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', self::NS_CBC);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:ext', self::NS_EXT);
        $dom->appendChild($root);

        // 1. ProfileID, ID, UUID, IssueDate, IssueTime, InvoiceTypeCode
        $this->appendCbc($dom, $root, 'ProfileID', self::PROFILE_ID);
        $this->appendCbc($dom, $root, 'ID', $data->invoiceNumber);
        $this->appendCbc($dom, $root, 'UUID', $data->uuid);
        $this->appendCbc($dom, $root, 'IssueDate', $data->issueDate);
        $this->appendCbc($dom, $root, 'IssueTime', $data->issueTime);

        $typeNode = $this->appendCbc($dom, $root, 'InvoiceTypeCode', $data->invoiceTypeCode);
        $typeNode->setAttribute('name', $data->invoiceTypeSubcode);

        if ($data->note !== null && trim($data->note) !== '') {
            $noteNode = $this->appendCbc($dom, $root, 'Note', trim($data->note));
            $noteNode->setAttribute('languageID', 'ar');
        }

        // 2. Currencies
        $this->appendCbc($dom, $root, 'DocumentCurrencyCode', $data->documentCurrencyCode);
        $this->appendCbc($dom, $root, 'TaxCurrencyCode', $data->taxCurrencyCode);

        // 3. BillingReference (Mandatory for 381 Credit Note & 383 Debit Note — BR-KSA-56)
        if ($data->billingReferenceId !== null && trim($data->billingReferenceId) !== '') {
            $billingRef = $this->appendCac($dom, $root, 'BillingReference');
            $invDocRef = $this->appendCac($dom, $billingRef, 'InvoiceDocumentReference');
            $this->appendCbc($dom, $invDocRef, 'ID', trim($data->billingReferenceId));
        }

        // 4. AdditionalDocumentReference: ICV, PIH, and optional QR
        $icvRef = $this->appendCac($dom, $root, 'AdditionalDocumentReference');
        $this->appendCbc($dom, $icvRef, 'ID', 'ICV');
        $this->appendCbc($dom, $icvRef, 'UUID', (string) $data->icv);

        $pihRef = $this->appendCac($dom, $root, 'AdditionalDocumentReference');
        $this->appendCbc($dom, $pihRef, 'ID', 'PIH');
        $pihAttach = $this->appendCac($dom, $pihRef, 'Attachment');
        $pihObj = $this->appendCbc($dom, $pihAttach, 'EmbeddedDocumentBinaryObject', $data->pih);
        $pihObj->setAttribute('mimeCode', 'text/plain');

        if ($data->qrCode !== null && trim($data->qrCode) !== '') {
            $qrRef = $this->appendCac($dom, $root, 'AdditionalDocumentReference');
            $this->appendCbc($dom, $qrRef, 'ID', 'QR');
            $qrAttach = $this->appendCac($dom, $qrRef, 'Attachment');
            $qrObj = $this->appendCbc($dom, $qrAttach, 'EmbeddedDocumentBinaryObject', trim($data->qrCode));
            $qrObj->setAttribute('mimeCode', 'text/plain');
        }

        // 5. AccountingSupplierParty
        $this->appendSupplierParty($dom, $root, $data->supplier);

        // 6. AccountingCustomerParty (minOccurs="1" in UBL 2.1 Invoice-2.xsd)
        $this->appendCustomerParty($dom, $root, $data->customer);

        // 7. Delivery (Mandatory for Standard 388 Tax Invoice — BR-KSA-15)
        if ($data->actualDeliveryDate !== null && trim($data->actualDeliveryDate) !== '') {
            $delivery = $this->appendCac($dom, $root, 'Delivery');
            $this->appendCbc($dom, $delivery, 'ActualDeliveryDate', trim($data->actualDeliveryDate));
        }

        // 8. PaymentMeans (with mandatory InstructionNote for 381/383 — BR-KSA-17)
        $paymentMeans = $this->appendCac($dom, $root, 'PaymentMeans');
        $this->appendCbc($dom, $paymentMeans, 'PaymentMeansCode', $data->paymentMeansCode);
        if ($data->instructionNote !== null && trim($data->instructionNote) !== '') {
            $this->appendCbc($dom, $paymentMeans, 'InstructionNote', trim($data->instructionNote));
        }

        // 9. Document-level AllowanceCharge (0..n)
        foreach ($data->allowanceCharges as $ac) {
            $acNode = $this->appendCac($dom, $root, 'AllowanceCharge');
            $this->appendCbc($dom, $acNode, 'ChargeIndicator', $ac['charge_indicator'] ? 'true' : 'false');
            $this->appendCbc($dom, $acNode, 'AllowanceChargeReason', (string) $ac['reason']);
            $this->appendAmount($dom, $acNode, 'Amount', (string) $ac['amount'], $data->documentCurrencyCode);

            $taxCat = $this->appendCac($dom, $acNode, 'TaxCategory');
            $this->appendCbc($dom, $taxCat, 'ID', (string) $ac['tax_category']);
            $this->appendCbc($dom, $taxCat, 'Percent', (string) $ac['tax_percent']);
            $taxScheme = $this->appendCac($dom, $taxCat, 'TaxScheme');
            $this->appendCbc($dom, $taxScheme, 'ID', 'VAT');
        }

        // 10. TaxTotal #1 (TaxAmount in TaxCurrencyCode SAR without subtotals — BR-KSA-52)
        $taxTotalCurrency = $this->appendCac($dom, $root, 'TaxTotal');
        $this->appendAmount($dom, $taxTotalCurrency, 'TaxAmount', $data->taxAmount, $data->taxCurrencyCode);

        // 11. TaxTotal #2 (Document currency with TaxSubtotal breakdown)
        $taxTotalDoc = $this->appendCac($dom, $root, 'TaxTotal');
        $this->appendAmount($dom, $taxTotalDoc, 'TaxAmount', $data->taxAmount, $data->documentCurrencyCode);

        foreach ($data->taxSubtotals as $sub) {
            $subNode = $this->appendCac($dom, $taxTotalDoc, 'TaxSubtotal');
            $this->appendAmount($dom, $subNode, 'TaxableAmount', (string) $sub['taxable_amount'], $data->documentCurrencyCode);
            $this->appendAmount($dom, $subNode, 'TaxAmount', (string) $sub['tax_amount'], $data->documentCurrencyCode);

            $catNode = $this->appendCac($dom, $subNode, 'TaxCategory');
            $this->appendCbc($dom, $catNode, 'ID', (string) $sub['tax_category']);
            $this->appendCbc($dom, $catNode, 'Percent', (string) $sub['tax_percent']);

            if ($sub['tax_category'] !== 'S') {
                if (! empty($sub['tax_exemption_reason_code'])) {
                    $this->appendCbc($dom, $catNode, 'TaxExemptionReasonCode', (string) $sub['tax_exemption_reason_code']);
                }
                if (! empty($sub['tax_exemption_reason'])) {
                    $this->appendCbc($dom, $catNode, 'TaxExemptionReason', (string) $sub['tax_exemption_reason']);
                }
            }

            $schemeNode = $this->appendCac($dom, $catNode, 'TaxScheme');
            $this->appendCbc($dom, $schemeNode, 'ID', 'VAT');
        }

        // 12. LegalMonetaryTotal
        $monetary = $this->appendCac($dom, $root, 'LegalMonetaryTotal');
        $this->appendAmount($dom, $monetary, 'LineExtensionAmount', $data->lineExtensionAmount, $data->documentCurrencyCode);
        $this->appendAmount($dom, $monetary, 'TaxExclusiveAmount', $data->taxExclusiveAmount, $data->documentCurrencyCode);
        $this->appendAmount($dom, $monetary, 'TaxInclusiveAmount', $data->taxInclusiveAmount, $data->documentCurrencyCode);
        $this->appendAmount($dom, $monetary, 'AllowanceTotalAmount', $data->allowanceTotalAmount, $data->documentCurrencyCode);
        if (bccomp($data->chargeTotalAmount, '0.00', 2) > 0) {
            $this->appendAmount($dom, $monetary, 'ChargeTotalAmount', $data->chargeTotalAmount, $data->documentCurrencyCode);
        }
        $this->appendAmount($dom, $monetary, 'PrepaidAmount', $data->prepaidAmount, $data->documentCurrencyCode);
        $this->appendAmount($dom, $monetary, 'PayableAmount', $data->payableAmount, $data->documentCurrencyCode);

        // 13. InvoiceLine (1..n)
        foreach ($data->lines as $line) {
            $this->appendInvoiceLine($dom, $root, $line, $data->documentCurrencyCode);
        }

        return $dom;
    }

    /**
     * @param  array<string, mixed>  $supplier
     */
    private function appendSupplierParty(DOMDocument $dom, DOMElement $root, array $supplier): void
    {
        $asp = $this->appendCac($dom, $root, 'AccountingSupplierParty');
        $party = $this->appendCac($dom, $asp, 'Party');

        if (! empty($supplier['party_id'])) {
            $pid = $this->appendCac($dom, $party, 'PartyIdentification');
            $idNode = $this->appendCbc($dom, $pid, 'ID', (string) $supplier['party_id']);
            if (! empty($supplier['party_id_scheme'])) {
                $idNode->setAttribute('schemeID', (string) $supplier['party_id_scheme']);
            }
        }

        $this->appendPostalAddress($dom, $party, $supplier);

        if (! empty($supplier['vat_number'])) {
            $pts = $this->appendCac($dom, $party, 'PartyTaxScheme');
            $this->appendCbc($dom, $pts, 'CompanyID', (string) $supplier['vat_number']);
            $ts = $this->appendCac($dom, $pts, 'TaxScheme');
            $this->appendCbc($dom, $ts, 'ID', 'VAT');
        }

        $ple = $this->appendCac($dom, $party, 'PartyLegalEntity');
        $this->appendCbc($dom, $ple, 'RegistrationName', (string) ($supplier['registration_name'] ?? ''));
    }

    /**
     * @param  array<string, mixed>|null  $customer
     */
    private function appendCustomerParty(DOMDocument $dom, DOMElement $root, ?array $customer): void
    {
        $acp = $this->appendCac($dom, $root, 'AccountingCustomerParty');
        $party = $this->appendCac($dom, $acp, 'Party');

        if ($customer === null) {
            return;
        }

        if (! empty($customer['party_id'])) {
            $pid = $this->appendCac($dom, $party, 'PartyIdentification');
            $idNode = $this->appendCbc($dom, $pid, 'ID', (string) $customer['party_id']);
            if (! empty($customer['party_id_scheme'])) {
                $idNode->setAttribute('schemeID', (string) $customer['party_id_scheme']);
            }
        }

        $hasAddressFields = ! empty($customer['street_name'])
            || ! empty($customer['city_name'])
            || ! empty($customer['building_number'])
            || ! empty($customer['postal_zone']);

        if ($hasAddressFields) {
            $this->appendPostalAddress($dom, $party, $customer);
        }

        if (! empty($customer['vat_number'])) {
            $pts = $this->appendCac($dom, $party, 'PartyTaxScheme');
            $this->appendCbc($dom, $pts, 'CompanyID', (string) $customer['vat_number']);
            $ts = $this->appendCac($dom, $pts, 'TaxScheme');
            $this->appendCbc($dom, $ts, 'ID', 'VAT');
        }

        if (! empty($customer['registration_name'])) {
            $ple = $this->appendCac($dom, $party, 'PartyLegalEntity');
            $this->appendCbc($dom, $ple, 'RegistrationName', (string) $customer['registration_name']);
        }
    }

    /**
     * @param  array<string, mixed>  $addr
     */
    private function appendPostalAddress(DOMDocument $dom, DOMElement $party, array $addr): void
    {
        $postal = $this->appendCac($dom, $party, 'PostalAddress');

        if (! empty($addr['street_name'])) {
            $this->appendCbc($dom, $postal, 'StreetName', (string) $addr['street_name']);
        }
        if (! empty($addr['additional_street_name'])) {
            $this->appendCbc($dom, $postal, 'AdditionalStreetName', (string) $addr['additional_street_name']);
        }
        if (! empty($addr['building_number'])) {
            $this->appendCbc($dom, $postal, 'BuildingNumber', (string) $addr['building_number']);
        }
        if (! empty($addr['plot_identification'])) {
            $this->appendCbc($dom, $postal, 'PlotIdentification', (string) $addr['plot_identification']);
        }
        if (! empty($addr['city_subdivision_name'])) {
            $this->appendCbc($dom, $postal, 'CitySubdivisionName', (string) $addr['city_subdivision_name']);
        }
        if (! empty($addr['city_name'])) {
            $this->appendCbc($dom, $postal, 'CityName', (string) $addr['city_name']);
        }
        if (! empty($addr['postal_zone'])) {
            $this->appendCbc($dom, $postal, 'PostalZone', (string) $addr['postal_zone']);
        }
        if (! empty($addr['country_subentity'])) {
            $this->appendCbc($dom, $postal, 'CountrySubentity', (string) $addr['country_subentity']);
        }

        $country = $this->appendCac($dom, $postal, 'Country');
        $this->appendCbc($dom, $country, 'IdentificationCode', (string) ($addr['country_code'] ?? 'SA'));
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function appendInvoiceLine(DOMDocument $dom, DOMElement $root, array $line, string $currency): void
    {
        $lineNode = $this->appendCac($dom, $root, 'InvoiceLine');
        $this->appendCbc($dom, $lineNode, 'ID', (string) $line['id']);

        $qtyNode = $this->appendCbc($dom, $lineNode, 'InvoicedQuantity', (string) $line['quantity']);
        $qtyNode->setAttribute('unitCode', (string) $line['unit_code']);

        $this->appendAmount($dom, $lineNode, 'LineExtensionAmount', (string) $line['line_extension_amount'], $currency);

        if (bccomp((string) ($line['allowance_amount'] ?? '0.00'), '0.00', 2) > 0) {
            $ac = $this->appendCac($dom, $lineNode, 'AllowanceCharge');
            $this->appendCbc($dom, $ac, 'ChargeIndicator', 'false');
            $this->appendCbc($dom, $ac, 'AllowanceChargeReason', (string) ($line['allowance_reason'] ?? 'Discount'));
            $this->appendAmount($dom, $ac, 'Amount', (string) $line['allowance_amount'], $currency);
        }

        if (bccomp((string) ($line['charge_amount'] ?? '0.00'), '0.00', 2) > 0) {
            $ac = $this->appendCac($dom, $lineNode, 'AllowanceCharge');
            $this->appendCbc($dom, $ac, 'ChargeIndicator', 'true');
            $this->appendCbc($dom, $ac, 'AllowanceChargeReason', (string) ($line['charge_reason'] ?? 'Charge'));
            $this->appendAmount($dom, $ac, 'Amount', (string) $line['charge_amount'], $currency);
        }

        // Line-level TaxTotal (KSA-11 TaxAmount & KSA-12 RoundingAmount — BR-KSA-50 & BR-KSA-51)
        $lineTaxTotal = $this->appendCac($dom, $lineNode, 'TaxTotal');
        $this->appendAmount($dom, $lineTaxTotal, 'TaxAmount', (string) $line['tax_amount'], $currency);
        $this->appendAmount($dom, $lineTaxTotal, 'RoundingAmount', (string) $line['rounding_amount'], $currency);

        // Item
        $itemNode = $this->appendCac($dom, $lineNode, 'Item');
        $this->appendCbc($dom, $itemNode, 'Name', (string) $line['name']);

        if (! empty($line['sku'])) {
            $sellerItem = $this->appendCac($dom, $itemNode, 'SellersItemIdentification');
            $this->appendCbc($dom, $sellerItem, 'ID', (string) $line['sku']);
        }

        $classifiedTax = $this->appendCac($dom, $itemNode, 'ClassifiedTaxCategory');
        $this->appendCbc($dom, $classifiedTax, 'ID', (string) $line['tax_category']);
        $this->appendCbc($dom, $classifiedTax, 'Percent', (string) $line['tax_percent']);
        $taxScheme = $this->appendCac($dom, $classifiedTax, 'TaxScheme');
        $this->appendCbc($dom, $taxScheme, 'ID', 'VAT');

        // Price
        $priceNode = $this->appendCac($dom, $lineNode, 'Price');
        $this->appendAmount($dom, $priceNode, 'PriceAmount', (string) $line['unit_price'], $currency);
        $baseQtyNode = $this->appendCbc($dom, $priceNode, 'BaseQuantity', (string) ($line['base_quantity'] ?? '1.0000'));
        $baseQtyNode->setAttribute('unitCode', (string) $line['unit_code']);
    }

    private function appendCac(DOMDocument $dom, DOMElement $parent, string $localName): DOMElement
    {
        $el = $dom->createElementNS(self::NS_CAC, "cac:{$localName}");
        $parent->appendChild($el);

        return $el;
    }

    private function appendCbc(DOMDocument $dom, DOMElement $parent, string $localName, string $value): DOMElement
    {
        $el = $dom->createElementNS(self::NS_CBC, "cbc:{$localName}");
        $el->appendChild($dom->createTextNode($value));
        $parent->appendChild($el);

        return $el;
    }

    private function appendAmount(
        DOMDocument $dom,
        DOMElement $parent,
        string $localName,
        string $amount,
        string $currency,
    ): DOMElement {
        $el = $this->appendCbc($dom, $parent, $localName, $amount);
        $el->setAttribute('currencyID', $currency);

        return $el;
    }
}
