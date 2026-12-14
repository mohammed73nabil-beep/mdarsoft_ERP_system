import React, { useState, useEffect, useRef, useMemo } from 'react';
import { Head, Link, useForm, usePage, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import RegisterDetailsModal from '@/Components/Sales/RegisterDetailsModal';
import PosHeldDraftsModal from '@/Components/Sales/PosHeldDraftsModal';
import PosRecentSalesModal from '@/Components/Sales/PosRecentSalesModal';
import ModalShell from '@/Components/Sales/ModalShell';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    Monitor,
    Plus,
    Minus,
    Power,
    PowerOff,
    Clock,
    DollarSign,
    Warehouse,
    Building2,
    Landmark,
    Calendar,
    ArrowRight,
    ShoppingCart,
    AlertCircle,
    CheckCircle2,
    Search,
    Trash2,
    CreditCard,
    Banknote,
    Receipt,
    Printer,
    User as UserIcon,
    Smartphone,
    X,
    RotateCcw,
    Sliders,
    FileText,
    Tag,
    Maximize2,
    Minimize2,
    Percent,
    Eye,
    Calculator,
    Truck,
    HelpCircle,
    PauseCircle,
    FileQuestion,
    UserPlus,
    History,
} from 'lucide-react';
import { QRCodeSVG } from 'qrcode.react';

export default function PosScreen({
    openSession = null,
    shiftSummary = null,
    branches = [],
    warehouses = [],
    treasuries = [],
    fiscalYears = [],
    customers = [],
    products = [],
    paymentMethods = [],
    categories = [],
    discounts = [],
    taxes = [],
    representatives = [],
    shippingCompanies = [],
    sellingPriceGroups = [],
    canCreateContact = false,
    userCanDiscount = false,
    userPerms = {},
    userCanOverrideMin = false,
    heldDraftsCount = 0,
    business = null,
}) {
    // -------------------------------------------------------------------------
    // Session Open Form State
    // -------------------------------------------------------------------------
    const {
        data: openData,
        setData: setOpenData,
        post: postOpen,
        processing: openProcessing,
        errors: openErrors,
    } = useForm({
        branch_id:       branches[0]?.id || '',
        warehouse_id:    warehouses[0]?.id || '',
        treasury_id:     treasuries[0]?.id || '',
        fiscal_year_id:  fiscalYears[0]?.id || '',
        opening_balance: '0',
        notes:           '',
    });

    const filteredWarehouses = openData.branch_id
        ? warehouses.filter(w => String(w.branch_id) === String(openData.branch_id))
        : warehouses;

    const filteredTreasuries = openData.branch_id
        ? treasuries.filter(t => String(t.branch_id) === String(openData.branch_id))
        : treasuries;

    const handleOpenSession = (e) => {
        e.preventDefault();
        postOpen('/sales/pos/open');
    };

    const { props: pageProps } = usePage();
    const getCsrfToken = () => {
        if (pageProps?.csrf_token) {
            return pageProps.csrf_token;
        }
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content');
        }
        return '';
    };

    // -------------------------------------------------------------------------
    // POS Terminal State (When Session is Open)
    // -------------------------------------------------------------------------
    const [selectedCategory, setSelectedCategory] = useState('all');
    const [searchQuery, setSearchQuery] = useState('');
    const [hideOutOfStock, setHideOutOfStock] = useState(false);
    const [showShiftMenu, setShowShiftMenu] = useState(false);
    const [showExtraOptions, setShowExtraOptions] = useState(false);
    const [customerList, setCustomerList] = useState(customers);
    const [selectedCustomer, setSelectedCustomer] = useState(null); // null = walk-in cash customer
    const [isCustomerSearchOpen, setIsCustomerSearchOpen] = useState(false);
    const [customerSearchQuery, setCustomerSearchQuery] = useState('');
    const [customerSearchResults, setCustomerSearchResults] = useState(customers);
    const [isSearchingCustomers, setIsSearchingCustomers] = useState(false);
    const [representativeId, setRepresentativeId] = useState('');
    const [shippingCompanyId, setShippingCompanyId] = useState('');
    const [sellingPriceGroupId, setSellingPriceGroupId] = useState('');
    const [shippingAmount, setShippingAmount] = useState(0);

    const [cart, setCart] = useState([]);
    const [variationSelectorProduct, setVariationSelectorProduct] = useState(null);
    const [headerDiscountType, setHeaderDiscountType] = useState('none'); // 'none' | 'fixed' | 'percentage'
    const [headerDiscountValue, setHeaderDiscountValue] = useState(0);

    // Modals
    const [isSerialModalOpen, setIsSerialModalOpen] = useState(false);
    const [activeCartIndexForSerial, setActiveCartIndexForSerial] = useState(null);
    const [serialSearchQuery, setSerialSearchQuery] = useState('');

    const [isPaymentModalOpen, setIsPaymentModalOpen] = useState(false);
    const [paymentSplits, setPaymentSplits] = useState([]);
    const [tenderedCash, setTenderedCash] = useState('');
    const [posNotes, setPosNotes] = useState('');
    const [isSubmittingCheckout, setIsSubmittingCheckout] = useState(false);
    const [checkoutError, setCheckoutError] = useState(null);

    // Completed Order / Receipt Print Modal
    const [completedOrder, setCompletedOrder] = useState(null);
    const [completedZatcaQr, setCompletedZatcaQr] = useState(null);
    const [isReceiptModalOpen, setIsReceiptModalOpen] = useState(false);

    // Close Session Modal & Shift Summary Modal
    const [isCloseSessionModalOpen, setIsCloseSessionModalOpen] = useState(false);
    const [isShiftSummaryModalOpen, setIsShiftSummaryModalOpen] = useState(false);
    const [actualClosingBalance, setActualClosingBalance] = useState('');
    const [closingNotes, setClosingNotes] = useState('');
    const [isClosingSession, setIsClosingSession] = useState(false);
    const [closeError, setCloseError] = useState(null);

    // Held Drafts & Recent Sales Modals
    const [isHeldDraftsModalOpen, setIsHeldDraftsModalOpen] = useState(false);
    const [heldDraftsList, setHeldDraftsList] = useState([]);
    const [heldCount, setHeldCount] = useState(heldDraftsCount || 0);

    const [isRecentSalesModalOpen, setIsRecentSalesModalOpen] = useState(false);
    const [recentSalesList, setRecentSalesList] = useState([]);

    // Quick Customer & Customer Preview Modals
    const [showQuickCustomerModal, setShowQuickCustomerModal] = useState(false);
    const [quickCustomerForm, setQuickCustomerForm] = useState({ name: '', phone: '', tax_number: '', credit_limit: '' });
    const [quickCustomerSaving, setQuickCustomerSaving] = useState(false);
    const [quickCustomerError, setQuickCustomerError] = useState(null);
    const [showCustomerPreview, setShowCustomerPreview] = useState(false);

    // Calculator Modal
    const [isCalculatorOpen, setIsCalculatorOpen] = useState(false);
    const [calcDisplay, setCalcDisplay] = useState('0');
    const [calcPrev, setCalcPrev] = useState(null);
    const [calcOp, setCalcOp] = useState(null);

    const barcodeInputRef = useRef(null);

    // Focus barcode input on mount and reset
    useEffect(() => {
        if (openSession && barcodeInputRef.current) {
            barcodeInputRef.current.focus();
        }
    }, [openSession]);

    // Keyboard Shortcuts
    useEffect(() => {
        const handleKeyDown = (e) => {
            if (!openSession) return;

            // F2: Open Payment
            if (e.key === 'F2') {
                e.preventDefault();
                if (cart.length > 0) {
                    openPaymentModal();
                }
            }
            // F1: إلغاء / مسح السلة (نفس زر إلغاء في الشريط السفلي)
            if (e.key === 'F1') {
                e.preventDefault();
                resetCart();
            }
            // F9: فاتورة جديدة (نفس الوظيفة، اختصار بديل لزر "جديدة" في الشريط العلوي)
            // F3: Focus Search/Barcode
            if (e.key === 'F3') {
                e.preventDefault();
                if (barcodeInputRef.current) barcodeInputRef.current.focus();
            }
            // F6: Save Draft
            if (e.key === 'F6') {
                e.preventDefault();
                handleSaveDraft();
            }
            // F7: Save Quotation
            if (e.key === 'F7') {
                e.preventDefault();
                handleSaveQuotation();
            }
            // F8: Hold Cart
            if (e.key === 'F8') {
                e.preventDefault();
                handleHoldCart();
            }
            // Esc: Close active modals
            if (e.key === 'Escape') {
                setIsSerialModalOpen(false);
                setIsPaymentModalOpen(false);
                setIsReceiptModalOpen(false);
                setIsCloseSessionModalOpen(false);
                setIsShiftSummaryModalOpen(false);
                setIsHeldDraftsModalOpen(false);
                setIsRecentSalesModalOpen(false);
                setShowQuickCustomerModal(false);
                setShowCustomerPreview(false);
                setIsCalculatorOpen(false);
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [openSession, cart]);

    // Fullscreen Toggle
    const toggleFullscreen = () => {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().catch(() => {});
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        }
    };

    // Debounced Customer Live Search (300ms)
    useEffect(() => {
        if (!isCustomerSearchOpen) return;
        const q = customerSearchQuery.trim().toLowerCase();
        if (!q) {
            setCustomerSearchResults(customerList);
            setIsSearchingCustomers(false);
            return;
        }
        setIsSearchingCustomers(true);
        const timer = setTimeout(() => {
            const matched = customerList.filter(c =>
                (c.name && c.name.toLowerCase().includes(q)) ||
                (c.phone && c.phone.toLowerCase().includes(q)) ||
                (c.code && String(c.code).toLowerCase().includes(q))
            );
            setCustomerSearchResults(matched);
            setIsSearchingCustomers(false);
        }, 300);
        return () => clearTimeout(timer);
    }, [customerSearchQuery, customerList, isCustomerSearchOpen]);

    // -------------------------------------------------------------------------
    // Products Filtering & Catalog
    // -------------------------------------------------------------------------
    const filteredProducts = useMemo(() => {
        return products.filter(p => {
            if (hideOutOfStock && (Number(p.stock_balance) || 0) <= 0) {
                return false;
            }
            const matchesCategory = selectedCategory === 'all' || String(p.category_id) === String(selectedCategory);
            const query = searchQuery.trim().toLowerCase();
            const matchesQuery = !query ||
                p.name.toLowerCase().includes(query) ||
                (p.sku && p.sku.toLowerCase().includes(query)) ||
                (p.barcode && p.barcode.toLowerCase().includes(query)) ||
                (p.available_serials && p.available_serials.some(s =>
                    s.serial_number?.toLowerCase().includes(query) ||
                    s.imei1?.toLowerCase().includes(query) ||
                    s.imei2?.toLowerCase().includes(query)
                ));
            return matchesCategory && matchesQuery;
        });
    }, [products, selectedCategory, searchQuery, hideOutOfStock]);

    // -------------------------------------------------------------------------
    // Cart Actions
    // -------------------------------------------------------------------------
    const addToCart = (product, specificSerial = null, selectedVariation = null) => {
        if (product.type === 'variable' && !selectedVariation) {
            setVariationSelectorProduct(product);
            return;
        }

        const isSerial = product.tracking_type === 'serial';
        const availableStock = selectedVariation
            ? (Number(selectedVariation.stock_balance) || 0)
            : (Number(product.stock_balance) || 0);

        const variationId = selectedVariation ? selectedVariation.id : null;
        const existingIndex = cart.findIndex(
            item => item.product.id === product.id && (item.variation_id || null) === variationId
        );

        if (existingIndex > -1) {
            const currentItem = cart[existingIndex];
            if (isSerial) {
                const availableSerialsCount = product.available_serials?.length || 0;
                if (currentItem.quantity >= availableSerialsCount) {
                    alert(`لا تتوفر أجهزة إضافية في المستودع لهذا المنتج (${availableSerialsCount} فقط).`);
                    return;
                }
                const newQty = currentItem.quantity + 1;
                let newSerials = [...currentItem.selectedSerials];
                if (specificSerial && !newSerials.includes(specificSerial.id)) {
                    newSerials.push(specificSerial.id);
                }
                const updatedCart = [...cart];
                updatedCart[existingIndex] = {
                    ...currentItem,
                    quantity: newQty,
                    selectedSerials: newSerials,
                };
                setCart(updatedCart);
            } else {
                if (currentItem.quantity + 1 > availableStock) {
                    alert(`الكمية المطلوبة تتجاوز الرصيد المتاح (${availableStock}).`);
                    return;
                }
                const updatedCart = [...cart];
                updatedCart[existingIndex] = {
                    ...currentItem,
                    quantity: currentItem.quantity + 1,
                };
                setCart(updatedCart);
            }
        } else {
            if (availableStock <= 0 && (isSerial || selectedVariation)) {
                alert(selectedVariation
                    ? 'هذه النسخة غير متوفرة حالياً في مستودع نقطة البيع.'
                    : 'هذا المنتج غير متوفر حالياً في مستودع نقطة البيع.');
                return;
            }

            const initialSerials = specificSerial ? [specificSerial.id] : [];
            const taxRate = product.tax ? Number(product.tax.rate) : 0;
            const taxType = product.tax_type ?? 'exclusive'; // exclusive|inclusive
            const effectivePrice = selectedVariation
                ? (Number(selectedVariation.selling_price ?? product.selling_price) || 0)
                : (Number(product.selling_price) || 0);

            setCart([...cart, {
                product,
                variation_id: variationId,
                variation_name: selectedVariation ? selectedVariation.name : null,
                quantity: 1,
                unitPrice: effectivePrice,
                minPrice: Number(product.min_selling_price) || 0,
                discountType: 'none',
                discountValue: 0,
                taxRate,
                taxType,
                selectedSerials: initialSerials,
            }]);
        }
    };

    const updateQuantity = (index, delta) => {
        const item = cart[index];
        const newQty = item.quantity + delta;
        if (newQty <= 0) {
            removeFromCart(index);
            return;
        }

        const isSerial = item.product.tracking_type === 'serial';
        const availableStock = Number(item.product.stock_balance) || 0;

        if (isSerial) {
            const availableSerialsCount = item.product.available_serials?.length || 0;
            if (newQty > availableSerialsCount) {
                alert(`الأجهزة المتوفرة في المستودع ${availableSerialsCount} فقط.`);
                return;
            }
            const updatedSerials = item.selectedSerials.slice(0, newQty);
            const updatedCart = [...cart];
            updatedCart[index] = { ...item, quantity: newQty, selectedSerials: updatedSerials };
            setCart(updatedCart);
        } else {
            if (newQty > availableStock) {
                alert(`الرصيد المتاح في المستودع هو ${availableStock}.`);
                return;
            }
            const updatedCart = [...cart];
            updatedCart[index] = { ...item, quantity: newQty };
            setCart(updatedCart);
        }
    };

    const updateUnitPrice = (index, newPrice) => {
        const item = cart[index];
        const priceNum = Number(newPrice) || 0;
        if (priceNum < item.minPrice && !userCanOverrideMin) {
            alert(`السعر المحدد أقل من الحد الأدنى (${item.minPrice} ر.س) وليس لديك صلاحية التجاوز.`);
            return;
        }
        const updatedCart = [...cart];
        updatedCart[index] = { ...item, unitPrice: priceNum };
        setCart(updatedCart);
    };

    const updateLineDiscount = (index, type, val) => {
        if (!userCanDiscount && Number(val) > 0) {
            alert('ليس لديك صلاحية تطبيق الخصم.');
            return;
        }
        const updatedCart = [...cart];
        updatedCart[index] = { ...cart[index], discountType: type, discountValue: Number(val) || 0 };
        setCart(updatedCart);
    };

    const removeFromCart = (index) => {
        setCart(cart.filter((_, i) => i !== index));
    };

    const resetCart = () => {
        setCart([]);
        setHeaderDiscountType('none');
        setHeaderDiscountValue(0);
        setSelectedCustomer(null);
        setRepresentativeId('');
        setShippingCompanyId('');
        setSellingPriceGroupId('');
        setShippingAmount(0);
        setCheckoutError(null);
        if (barcodeInputRef.current) barcodeInputRef.current.focus();
    };

    // Fast Barcode / Serial Scan Handler
    const handleBarcodeSubmit = (e) => {
        e.preventDefault();
        const code = searchQuery.trim();
        if (!code) return;

        // 1. Try to find serial matching code
        for (const prod of products) {
            if (prod.tracking_type === 'serial' && prod.available_serials) {
                const foundSerial = prod.available_serials.find(s =>
                    s.serial_number?.toLowerCase() === code.toLowerCase() ||
                    s.imei1 === code ||
                    s.imei2 === code
                );
                if (foundSerial) {
                    addToCart(prod, foundSerial);
                    setSearchQuery('');
                    return;
                }
            }
        }

        // 2. Try to find product by barcode or SKU
        const matchedProduct = products.find(p =>
            p.barcode?.toLowerCase() === code.toLowerCase() ||
            p.sku?.toLowerCase() === code.toLowerCase()
        );

        if (matchedProduct) {
            addToCart(matchedProduct);
            setSearchQuery('');
        }
    };

    // -------------------------------------------------------------------------
    // Serial Selection Modal Logic
    // -------------------------------------------------------------------------
    const openSerialModal = (cartIndex) => {
        setActiveCartIndexForSerial(cartIndex);
        setSerialSearchQuery('');
        setIsSerialModalOpen(true);
    };

    const toggleSerialSelection = (serialId) => {
        if (activeCartIndexForSerial === null) return;
        const item = cart[activeCartIndexForSerial];
        let newSelected = [...item.selectedSerials];

        if (newSelected.includes(serialId)) {
            newSelected = newSelected.filter(id => id !== serialId);
        } else {
            if (newSelected.length >= item.quantity) {
                alert(`تم تحديد عدد الأجهزة المطلوب بالفعل (${item.quantity}). لزيادة الأجهزة قم بزيادة كمية السطر.`);
                return;
            }
            newSelected.push(serialId);
        }

        const updatedCart = [...cart];
        updatedCart[activeCartIndexForSerial] = {
            ...item,
            selectedSerials: newSelected,
        };
        setCart(updatedCart);
    };

    // -------------------------------------------------------------------------
    // Financial Computations
    // -------------------------------------------------------------------------
    const { subtotal, totalLineDiscounts, headerDiscountAmount, taxTotal, grandTotal, totalItemsCount } = useMemo(() => {
        let sub = 0;
        let lineDisc = 0;
        let tax = 0;
        let itemsCount = 0;

        cart.forEach(item => {
            const rawLineTotal = item.unitPrice * item.quantity;
            let lineDiscountAmt = 0;
            if (item.discountType === 'percentage') {
                lineDiscountAmt = (rawLineTotal * item.discountValue) / 100;
            } else if (item.discountType === 'fixed') {
                lineDiscountAmt = item.discountValue;
            }
            lineDiscountAmt = Math.min(lineDiscountAmt, rawLineTotal);

            const netLineTotal = rawLineTotal - lineDiscountAmt;
            // احتساب الضريبة بحسب نوعها (exclusive أو inclusive)
            let lineTax = 0;
            if (item.taxRate > 0) {
                if (item.taxType === 'inclusive') {
                    lineTax = netLineTotal * item.taxRate / (100 + item.taxRate);
                } else {
                    lineTax = netLineTotal * item.taxRate / 100;
                }
            }

            // المجموع قبل الضريبة للسطر
            const lineSubtotalBeforeTax = item.taxType === 'inclusive'
                ? (netLineTotal - lineTax + lineDiscountAmt)
                : rawLineTotal;

            sub += lineSubtotalBeforeTax;
            lineDisc += lineDiscountAmt;
            tax += lineTax;
            itemsCount += Number(item.quantity) || 0;
        });

        let headerDiscAmt = 0;
        const netAfterLineDisc = sub - lineDisc;
        if (headerDiscountType === 'percentage') {
            headerDiscAmt = (netAfterLineDisc * Number(headerDiscountValue)) / 100;
        } else if (headerDiscountType === 'fixed') {
            headerDiscAmt = Number(headerDiscountValue) || 0;
        }
        headerDiscAmt = Math.min(headerDiscAmt, netAfterLineDisc);

        const shippingAmtNum = Number(shippingAmount) || 0;
        const finalTotal = Math.max(0, netAfterLineDisc - headerDiscAmt + tax) + shippingAmtNum;

        return {
            subtotal: sub,
            totalLineDiscounts: lineDisc,
            headerDiscountAmount: headerDiscAmt,
            taxTotal: tax,
            grandTotal: finalTotal,
            totalItemsCount: itemsCount,
        };
    }, [cart, headerDiscountType, headerDiscountValue, shippingAmount]);

    // -------------------------------------------------------------------------
    // Payment Modal & Multi-payment Settlement
    // -------------------------------------------------------------------------
    const validateSerialsBeforeCheckout = () => {
        for (let i = 0; i < cart.length; i++) {
            const item = cart[i];
            if (item.product.tracking_type === 'serial') {
                if (item.selectedSerials.length !== item.quantity) {
                    alert(`المنتج "${item.product.name}" يتطلب اختيار ${item.quantity} رقم تسلسلي/IMEI (المحدد حالياً: ${item.selectedSerials.length}).`);
                    openSerialModal(i);
                    return false;
                }
            }
        }
        return true;
    };

    const openPaymentModal = (preferredType = 'cash') => {
        if (cart.length === 0) {
            alert('السلة فارغة.');
            return;
        }
        if (!validateSerialsBeforeCheckout()) return;

        let defaultMethod = null;
        if (preferredType === 'card') {
            defaultMethod = paymentMethods.find(m => m.type === 'card' || m.type === 'network' || m.type === 'bank');
        } else if (preferredType === 'credit') {
            defaultMethod = paymentMethods.find(m => m.type === 'credit');
        } else {
            defaultMethod = paymentMethods.find(m => m.type === 'cash');
        }
        if (!defaultMethod) defaultMethod = paymentMethods[0];

        setPaymentSplits([{
            payment_method_id: defaultMethod?.id || '',
            amount: grandTotal.toFixed(2),
        }]);
        setTenderedCash(grandTotal.toFixed(2));
        setCheckoutError(null);
        setIsPaymentModalOpen(true);
    };

    const addPaymentSplit = () => {
        const usedMethodIds = paymentSplits.map(s => Number(s.payment_method_id));
        const nextMethod = paymentMethods.find(m => !usedMethodIds.includes(m.id)) || paymentMethods[0];

        const totalAssigned = paymentSplits.reduce((acc, curr) => acc + (Number(curr.amount) || 0), 0);
        const remainder = Math.max(0, grandTotal - totalAssigned);

        setPaymentSplits([...paymentSplits, {
            payment_method_id: nextMethod?.id || '',
            amount: remainder.toFixed(2),
        }]);
    };

    const removePaymentSplit = (idx) => {
        if (paymentSplits.length <= 1) return;
        setPaymentSplits(paymentSplits.filter((_, i) => i !== idx));
    };

    const updatePaymentSplit = (idx, field, val) => {
        const updated = [...paymentSplits];
        updated[idx] = { ...updated[idx], [field]: val };
        setPaymentSplits(updated);
    };

    const totalPaidInSplits = paymentSplits.reduce((acc, curr) => acc + (Number(curr.amount) || 0), 0);
    const splitDifference = grandTotal - totalPaidInSplits;

    const cashSplit = paymentSplits.find(s => {
        const m = paymentMethods.find(pm => String(pm.id) === String(s.payment_method_id));
        return m?.type === 'cash';
    });
    const changeDue = Math.max(0, (Number(tenderedCash) || 0) - (Number(cashSplit?.amount) || 0));

    const handleQuickCash = (amount) => {
        setTenderedCash(String(amount));
    };

    // -------------------------------------------------------------------------
    // Direct Checkout Execution (Core checkout function)
    // -------------------------------------------------------------------------
    const executeCheckoutWithSplits = async (splits, isCredit = false) => {
        setCheckoutError(null);

        if (cart.length === 0) {
            alert('السلة فارغة.');
            return;
        }

        if (!validateSerialsBeforeCheckout()) return;

        if (isCredit && !selectedCustomer) {
            alert('البيع الآجل يتطلب تحديد عميل مسجل في النظام.');
            return;
        }

        setIsSubmittingCheckout(true);

        const payload = {
            pos_session_id: openSession.id,
            idempotency_key: `pos_${openSession.id}_${Date.now()}_${Math.random().toString(36).substring(2, 9)}`,
            contact_id: selectedCustomer?.id || null,
            representative_id: representativeId || null,
            shipping_company_id: shippingCompanyId || null,
            selling_price_group_id: sellingPriceGroupId || null,
            shipping_amount: Number(shippingAmount) || 0,
            is_credit: isCredit,
            discount_type: headerDiscountType === 'none' ? null : headerDiscountType,
            discount_value: headerDiscountType === 'none' ? 0 : headerDiscountValue,
            notes: posNotes,
            lines: cart.map(item => {
                const rawLine = item.unitPrice * item.quantity;
                const disc = item.discountType === 'percentage'
                    ? rawLine * item.discountValue / 100
                    : (item.discountType === 'fixed' ? item.discountValue : 0);
                const net = rawLine - Math.min(disc, rawLine);
                // نرسل tax_amount للإشارة (الخادم سيعيد حسابه من إعداد المنتج)
                const taxAmt = item.taxRate > 0
                    ? (item.taxType === 'inclusive'
                        ? net * item.taxRate / (100 + item.taxRate)
                        : net * item.taxRate / 100)
                    : 0;
                return {
                    product_id: item.product.id,
                    variation_id: item.variation_id || null,
                    quantity: item.quantity,
                    unit_price: item.unitPrice,
                    discount_type: item.discountType === 'none' ? null : item.discountType,
                    discount_value: item.discountType === 'none' ? 0 : item.discountValue,
                    tax_amount: taxAmt,
                    serials: item.selectedSerials,
                };
            }),
            payments: splits.map(s => ({
                payment_method_id: s.payment_method_id,
                amount: Number(s.amount),
                reference: s.reference || null,
            })),
        };

        try {
            const response = await fetch('/sales/pos/checkout', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                const errMsg = result.message || 'حدث خطأ أثناء إتمام عملية البيع.';
                setCheckoutError(errMsg);
                alert(errMsg);
                setIsSubmittingCheckout(false);
                return;
            }

            setCompletedOrder(result.order);
            setCompletedZatcaQr(result.zatca_qr || null);
            setIsPaymentModalOpen(false);
            setIsReceiptModalOpen(true);
            resetCart();
            setIsSubmittingCheckout(false);

            router.reload({ only: ['products', 'openSession'] });
        } catch (err) {
            const errMsg = 'تعذر الاتصال بالخادم. يرجى التحقق من الشبكة وإعادة المحاولة.';
            setCheckoutError(errMsg);
            alert(errMsg);
            setIsSubmittingCheckout(false);
        }
    };

    const handleCheckout = () => {
        const paidSplits = paymentSplits.filter(s => {
            const m = paymentMethods.find(pm => String(pm.id) === String(s.payment_method_id));
            return m && !['credit', 'check'].includes(m.type) && Number(s.amount) > 0;
        });

        const hasPartialCredit = splitDifference > 0.05;
        if (hasPartialCredit && !selectedCustomer) {
            setCheckoutError('البيع الآجل أو السداد الجزئي يتطلب تحديد عميل مسجل في النظام.');
            return;
        }

        if (splitDifference < -0.05) {
            setCheckoutError(`مجموع الدفعات (${totalPaidInSplits.toFixed(2)}) يتجاوز إجمالي الفاتورة (${grandTotal.toFixed(2)}).`);
            return;
        }

        executeCheckoutWithSplits(paidSplits, hasPartialCredit);
    };

    // -------------------------------------------------------------------------
    // Quick Bottom Dock Actions (The 9 Buttons)
    // -------------------------------------------------------------------------
    // 1. مسودة (Draft)
    const handleSaveDraft = async () => {
        if (cart.length === 0) {
            alert('السلة فارغة.');
            return;
        }
        try {
            const payload = {
                contact_id: selectedCustomer?.id || null,
                discount_amount: headerDiscountAmount,
                tax_amount: taxTotal,
                notes: posNotes || 'مسودة من نقطة البيع',
                cart_items: cart.map(item => ({
                    product_id: item.product.id,
                    variation_id: item.variation_id || null,
                    quantity: item.quantity,
                    unit_price: item.unitPrice,
                    discount_amount: item.discountType === 'percentage'
                        ? (item.unitPrice * item.quantity * item.discountValue) / 100
                        : item.discountValue,
                    tax_amount: (item.unitPrice * item.quantity * item.taxRate) / 100,
                    total_amount: item.unitPrice * item.quantity,
                })),
            };
            const res = await fetch('/sales/pos/draft', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message || 'تم حفظ المسودة بنجاح.');
                resetCart();
            } else {
                alert(data.message || 'فشل حفظ المسودة.');
            }
        } catch (e) {
            alert('حدث خطأ أثناء حفظ المسودة.');
        }
    };

    // 2. عرض سعر (Quotation)
    const handleSaveQuotation = async () => {
        if (cart.length === 0) {
            alert('السلة فارغة.');
            return;
        }
        try {
            const payload = {
                contact_id: selectedCustomer?.id || null,
                discount_amount: headerDiscountAmount,
                notes: posNotes || 'عرض سعر من نقطة البيع',
                cart_items: cart.map(item => ({
                    product_id: item.product.id,
                    variation_id: item.variation_id || null,
                    quantity: item.quantity,
                    unit_price: item.unitPrice,
                    discount_amount: item.discountType === 'percentage'
                        ? (item.unitPrice * item.quantity * item.discountValue) / 100
                        : item.discountValue,
                    tax_amount: (item.unitPrice * item.quantity * item.taxRate) / 100,
                    total_amount: item.unitPrice * item.quantity,
                })),
            };
            const res = await fetch('/sales/pos/quotation', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message || 'تم إصدار عرض السعر بنجاح.');
                resetCart();
            } else {
                alert(data.message || 'فشل إصدار عرض السعر.');
            }
        } catch (e) {
            alert('حدث خطأ أثناء إصدار عرض السعر.');
        }
    };

    // 3. تعليق (Hold)
    const handleHoldCart = async () => {
        if (cart.length === 0) {
            alert('السلة فارغة.');
            return;
        }
        try {
            const payload = {
                contact_id: selectedCustomer?.id || null,
                discount_amount: headerDiscountAmount,
                tax_amount: taxTotal,
                notes: posNotes || 'فاتورة معلقة من نقطة البيع',
                cart_items: cart.map(item => ({
                    product_id: item.product.id,
                    variation_id: item.variation_id || null,
                    quantity: item.quantity,
                    unit_price: item.unitPrice,
                    discount_amount: item.discountType === 'percentage'
                        ? (item.unitPrice * item.quantity * item.discountValue) / 100
                        : item.discountValue,
                    tax_amount: (item.unitPrice * item.quantity * item.taxRate) / 100,
                    total_amount: item.unitPrice * item.quantity,
                    selected_serials: item.selectedSerials,
                })),
            };
            const res = await fetch('/sales/pos/hold', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message || 'تم تعليق الفاتورة بنجاح.');
                setHeldCount(prev => prev + 1);
                resetCart();
            } else {
                alert(data.message || 'فشل تعليق الفاتورة.');
            }
        } catch (e) {
            alert('حدث خطأ أثناء تعليق الفاتورة.');
        }
    };

    // 4. بطاقة (Card / Mada)
    const handleCardCheckout = () => {
        openPaymentModal('card');
    };

    // 5. بيع أجل (Credit Sale)
    const handleCreditCheckout = () => {
        if (cart.length === 0) {
            alert('السلة فارغة.');
            return;
        }
        if (!selectedCustomer) {
            alert('البيع الآجل يتطلب تحديد عميل مسجل في النظام.');
            return;
        }
        if (!validateSerialsBeforeCheckout()) return;
        executeCheckoutWithSplits([], true);
    };

    // 6. كاش (Cash)
    const handleCashCheckout = () => {
        openPaymentModal('cash');
    };

    // 7. العمليات الأخيرة (Recent transactions)
    const handleOpenRecentSales = async () => {
        try {
            const res = await fetch('/sales/pos/recent-sales', {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (data.success) {
                setRecentSalesList(data.sales || []);
                setIsRecentSalesModalOpen(true);
            }
        } catch (e) {
            alert('تعذر تحميل العمليات الأخيرة.');
        }
    };

    // 8. المسودات المعلقة (Held Drafts)
    const handleOpenHeldDrafts = async () => {
        try {
            const res = await fetch('/sales/pos/held-drafts', {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (data.success) {
                setHeldDraftsList(data.drafts || []);
                setHeldCount(data.drafts?.length || 0);
                setIsHeldDraftsModalOpen(true);
            }
        } catch (e) {
            alert('تعذر تحميل الفواتير المعلقة.');
        }
    };

    const handleRestoreHeldDraft = async (draft) => {
        try {
            const res = await fetch(`/sales/pos/restore-held/${draft.id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });
            const data = await res.json();
            if (!data.success) {
                alert(data.message || 'فشل استرجاع الفاتورة المعلقة.');
                return;
            }

            // Map cart items
            const restoredItems = (data.cart_items || []).map(ci => {
                const prod = products.find(p => p.id === ci.product_id) || {
                    id: ci.product_id,
                    name: ci.name,
                    sku: ci.sku,
                    barcode: ci.barcode,
                    tracking_type: ci.tracking_type,
                    selling_price: ci.unit_price,
                    min_selling_price: 0,
                    stock_balance: 999,
                };
                const serialIds = (ci.selected_serials || []).map(s => s.id);
                return {
                    product: prod,
                    quantity: Number(ci.quantity) || 1,
                    unitPrice: Number(ci.unit_price) || 0,
                    minPrice: Number(prod.min_selling_price) || 0,
                    discountType: ci.discount_amount > 0 ? 'fixed' : 'none',
                    discountValue: Number(ci.discount_amount) || 0,
                    taxRate: prod.tax ? Number(prod.tax?.rate ?? 0) : 0,
                    taxType: prod.tax_type ?? 'exclusive',
                    selectedSerials: serialIds,
                };
            });

            setCart(restoredItems);
            if (data.contact_id) {
                const c = customerList.find(cust => cust.id === data.contact_id);
                if (c) setSelectedCustomer(c);
            }
            if (data.notes) setPosNotes(data.notes);

            setHeldCount(prev => Math.max(0, prev - 1));
            setIsHeldDraftsModalOpen(false);
            alert('تم استعادة الفاتورة المعلقة إلى السلة بنجاح.');
        } catch (e) {
            alert('حدث خطأ أثناء استعادة الفاتورة المعلقة.');
        }
    };

    const handleDeleteHeldDraft = async (draft) => {
        if (!confirm('هل أنت متأكد من حذف هذه الفاتورة المعلقة نهائياً؟')) return;
        try {
            const res = await fetch(`/sales/pos/held-drafts/${draft.id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });
            const data = await res.json();
            if (data.success) {
                setHeldDraftsList(prev => prev.filter(d => d.id !== draft.id));
                setHeldCount(prev => Math.max(0, prev - 1));
            } else {
                alert(data.message || 'فشل حذف الفاتورة المعلقة.');
            }
        } catch (e) {
            alert('حدث خطأ أثناء حذف الفاتورة المعلقة.');
        }
    };

    // Quick Customer Creation
    const handleQuickCustomerSubmit = async (e) => {
        e.preventDefault();
        setQuickCustomerError(null);
        setQuickCustomerSaving(true);

        try {
            const payload = {
                type: 'customer',
                name: quickCustomerForm.name?.trim(),
                phone: quickCustomerForm.phone?.trim() || null,
                tax_number: quickCustomerForm.tax_number?.trim() || null,
                credit_limit: quickCustomerForm.credit_limit ? Number(quickCustomerForm.credit_limit) : 0,
            };

            const res = await fetch('/contacts/customers', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (res.ok && data.contact) {
                setCustomerList(prev => [data.contact, ...prev]);
                setSelectedCustomer(data.contact);
                setShowQuickCustomerModal(false);
                setQuickCustomerForm({ name: '', phone: '', tax_number: '', credit_limit: '' });
            } else {
                const errMsg = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'فشل حفظ العميل.');
                setQuickCustomerError(errMsg);
            }
        } catch (err) {
            setQuickCustomerError('تعذر الاتصال بالخادم لحفظ العميل.');
        } finally {
            setQuickCustomerSaving(false);
        }
    };

    // Calculator Actions
    const handleCalcDigit = (d) => {
        setCalcDisplay(prev => prev === '0' ? String(d) : prev + String(d));
    };
    const handleCalcOp = (op) => {
        setCalcPrev(Number(calcDisplay));
        setCalcOp(op);
        setCalcDisplay('0');
    };
    const handleCalcEqual = () => {
        if (calcPrev === null || !calcOp) return;
        const cur = Number(calcDisplay);
        let res = 0;
        if (calcOp === '+') res = calcPrev + cur;
        if (calcOp === '-') res = calcPrev - cur;
        if (calcOp === '*') res = calcPrev * cur;
        if (calcOp === '/') res = cur !== 0 ? calcPrev / cur : 0;
        setCalcDisplay(String(res));
        setCalcPrev(null);
        setCalcOp(null);
    };
    const handleCalcClear = () => {
        setCalcDisplay('0');
        setCalcPrev(null);
        setCalcOp(null);
    };

    // -------------------------------------------------------------------------
    // Close Session Execution
    // -------------------------------------------------------------------------
    const handleCloseSession = (e) => {
        e.preventDefault();
        setCloseError(null);
        setIsClosingSession(true);

        router.post(`/sales/pos/${openSession.id}/close`, {
            actual_closing: actualClosingBalance,
            notes: closingNotes,
        }, {
            onError: (errs) => {
                setCloseError(errs.actual_closing || errs.error || 'حدث خطأ أثناء إغلاق الجلسة.');
                setIsClosingSession(false);
            },
            onSuccess: () => {
                setIsCloseSessionModalOpen(false);
                setIsClosingSession(false);
            },
        });
    };

    const handlePrintReceipt = () => {
        const receiptEl = document.getElementById('pos-thermal-receipt');
        if (!receiptEl) {
            window.print();
            return;
        }

        const printFrame = document.createElement('iframe');
        printFrame.style.position = 'fixed';
        printFrame.style.top = '-9999px';
        printFrame.style.left = '-9999px';
        printFrame.style.width = '80mm';
        printFrame.style.height = '0';
        printFrame.style.border = 'none';
        document.body.appendChild(printFrame);

        const frameDoc = printFrame.contentWindow || printFrame.contentDocument;
        const doc = frameDoc.document || frameDoc;

        doc.open();
        doc.write(`
            <!DOCTYPE html>
            <html dir="rtl" lang="ar">
            <head>
                <meta charset="utf-8">
                <title>طباعة إيصال نقطة البيع</title>
                <style>
                    @page {
                        size: 80mm auto;
                        margin: 2mm;
                    }
                    * {
                        box-sizing: border-box;
                    }
                    body {
                        font-family: monospace, Tahoma, sans-serif;
                        font-size: 11px;
                        color: #000;
                        background: #fff;
                        margin: 0;
                        padding: 6px;
                        direction: rtl;
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                    table {
                        width: 100%;
                        border-collapse: collapse;
                    }
                    th, td {
                        padding: 3px 0;
                    }
                    .text-center { text-align: center; }
                    .text-start { text-align: right; }
                    .text-end { text-align: left; }
                </style>
            </head>
            <body>
                ${receiptEl.innerHTML}
                <script>
                    window.onload = function() {
                        window.focus();
                        window.print();
                    };
                </script>
            </body>
            </html>
        `);
        doc.close();

        setTimeout(() => {
            if (document.body.contains(printFrame)) {
                document.body.removeChild(printFrame);
            }
        }, 2000);
    };

    // =========================================================================
    // RENDER: 1. If NO Session is Open -> Show Opening Screen
    // =========================================================================
    if (!openSession) {
        return (
            <AppLayout>
                <Head title="نقطة البيع — فتح جلسة كاشير" />

                <div style={{ padding: '32px 24px', maxWidth: '800px', margin: '0 auto' }}>
                    <div style={{
                        display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                        marginBottom: '32px',
                    }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '16px' }}>
                            <div style={{
                                width: '56px', height: '56px', borderRadius: '16px',
                                background: 'linear-gradient(135deg, #4f46e5, #7c3aed)',
                                display: 'flex', alignItems: 'center', justifyContent: 'center',
                                boxShadow: '0 8px 16px rgba(79, 70, 229, 0.25)',
                            }}>
                                <Monitor size={28} color="#fff" />
                            </div>
                            <div>
                                <h1 style={{ margin: 0, fontSize: '24px', fontWeight: 800, color: '#0f172a' }}>
                                    نقطة البيع (POS Terminal)
                                </h1>
                                <p style={{ margin: '4px 0 0', fontSize: '14px', color: '#64748b' }}>
                                    افتح جلسة كاشير جديدة لبدء عمليات البيع واستقبال المدفوعات
                                </p>
                            </div>
                        </div>

                        <Link
                            href="/sales/pos-list"
                            style={{
                                display: 'flex', alignItems: 'center', gap: '8px',
                                padding: '10px 18px', borderRadius: '10px',
                                background: '#fff', border: '1px solid #cbd5e1',
                                color: '#475569', textDecoration: 'none',
                                fontSize: '14px', fontWeight: 600,
                            }}
                        >
                            <Clock size={16} />
                            فواتير وجلسات نقطة البيع
                        </Link>
                    </div>

                    <div style={{
                        background: '#fff', borderRadius: '20px', border: '1px solid #e2e8f0',
                        boxShadow: '0 10px 30px rgba(0,0,0,0.04)', padding: '32px',
                    }}>
                        <form onSubmit={handleOpenSession}>
                            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: '20px', marginBottom: '24px' }}>
                                <div>
                                    <label style={{ display: 'block', fontSize: '14px', fontWeight: 700, color: '#334155', marginBottom: '8px' }}>
                                        الفرع <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
                                    <select
                                        value={openData.branch_id}
                                        onChange={e => setOpenData('branch_id', e.target.value)}
                                        style={{
                                            width: '100%', padding: '12px 14px', borderRadius: '10px',
                                            border: '1px solid #cbd5e1', fontSize: '14px', fontWeight: 600,
                                        }}
                                    >
                                        {branches.map(b => (
                                            <option key={b.id} value={b.id}>{b.name}</option>
                                        ))}
                                    </select>
                                    {openErrors.branch_id && (
                                        <p style={{ color: '#ef4444', fontSize: '12px', marginTop: '4px' }}>{openErrors.branch_id}</p>
                                    )}
                                </div>

                                <div>
                                    <label style={{ display: 'block', fontSize: '14px', fontWeight: 700, color: '#334155', marginBottom: '8px' }}>
                                        مستودع المبيعات <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
                                    <select
                                        value={openData.warehouse_id}
                                        onChange={e => setOpenData('warehouse_id', e.target.value)}
                                        style={{
                                            width: '100%', padding: '12px 14px', borderRadius: '10px',
                                            border: '1px solid #cbd5e1', fontSize: '14px', fontWeight: 600,
                                        }}
                                    >
                                        {filteredWarehouses.map(w => (
                                            <option key={w.id} value={w.id}>{w.name}</option>
                                        ))}
                                    </select>
                                    {openErrors.warehouse_id && (
                                        <p style={{ color: '#ef4444', fontSize: '12px', marginTop: '4px' }}>{openErrors.warehouse_id}</p>
                                    )}
                                </div>

                                <div>
                                    <label style={{ display: 'block', fontSize: '14px', fontWeight: 700, color: '#334155', marginBottom: '8px' }}>
                                        خزينة النقدية (الدرج) <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
                                    <select
                                        value={openData.treasury_id}
                                        onChange={e => setOpenData('treasury_id', e.target.value)}
                                        style={{
                                            width: '100%', padding: '12px 14px', borderRadius: '10px',
                                            border: '1px solid #cbd5e1', fontSize: '14px', fontWeight: 600,
                                        }}
                                    >
                                        {filteredTreasuries.map(t => (
                                            <option key={t.id} value={t.id}>{t.name}</option>
                                        ))}
                                    </select>
                                    {openErrors.treasury_id && (
                                        <p style={{ color: '#ef4444', fontSize: '12px', marginTop: '4px' }}>{openErrors.treasury_id}</p>
                                    )}
                                </div>

                                <div>
                                    <label style={{ display: 'block', fontSize: '14px', fontWeight: 700, color: '#334155', marginBottom: '8px' }}>
                                        السنة المالية <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
                                    <select
                                        value={openData.fiscal_year_id}
                                        onChange={e => setOpenData('fiscal_year_id', e.target.value)}
                                        style={{
                                            width: '100%', padding: '12px 14px', borderRadius: '10px',
                                            border: '1px solid #cbd5e1', fontSize: '14px', fontWeight: 600,
                                        }}
                                    >
                                        {fiscalYears.map(fy => (
                                            <option key={fy.id} value={fy.id}>{fy.name}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div style={{ marginBottom: '24px' }}>
                                <label style={{ display: 'block', fontSize: '14px', fontWeight: 700, color: '#334155', marginBottom: '8px' }}>
                                    الرصيد الافتتاحي في الدرج (ر.س) <span style={{ color: '#ef4444' }}>*</span>
                                </label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    required
                                    value={openData.opening_balance}
                                    onChange={e => setOpenData('opening_balance', e.target.value)}
                                    placeholder="0.00"
                                    style={{
                                        width: '100%', padding: '12px 14px', borderRadius: '10px',
                                        border: '1px solid #cbd5e1', fontSize: '16px', fontWeight: 700,
                                        boxSizing: 'border-box',
                                    }}
                                />
                            </div>

                            <button
                                type="submit"
                                disabled={openProcessing}
                                style={{
                                    width: '100%', padding: '14px 24px', borderRadius: '12px',
                                    background: 'linear-gradient(135deg, #4f46e5, #6366f1)',
                                    color: '#fff', fontSize: '16px', fontWeight: 700, border: 'none',
                                    cursor: openProcessing ? 'not-allowed' : 'pointer',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '10px',
                                    boxShadow: '0 4px 12px rgba(79, 70, 229, 0.3)',
                                }}
                            >
                                <Power size={20} />
                                {openProcessing ? 'جاري فتح الجلسة...' : 'فتح الجلسة وبدء البيع'}
                            </button>
                        </form>
                    </div>
                </div>
            </AppLayout>
        );
    }

    // =========================================================================
    // RENDER: 2. Active POS Terminal Screen (High Speed Cashier Interface)
    // =========================================================================
    return (
        <div className="flex flex-col h-screen bg-slate-50 text-slate-800 overflow-hidden" dir="rtl">
            <Head title={`نقطة البيع — جلسة ${openSession.session_number}`} />

            {/* ------------------------------------------------------------- */}
            {/* Top Bar: Clean Modern SaaS Header (h-14)                      */}
            {/* ------------------------------------------------------------- */}
            <header className="h-14 bg-slate-900 text-white px-4 flex items-center justify-between border-b border-slate-800 shrink-0 z-20">
                {/* Right: Session Info */}
                <div className="flex items-center gap-3">
                    <div className="flex items-center gap-2 bg-slate-800 px-3 py-1.5 rounded-lg border border-slate-700/70">
                        <Monitor size={16} className="text-indigo-400" />
                        <span className="font-bold text-sm tracking-tight">
                            جلسة: {openSession.session_number}
                        </span>
                    </div>

                    <div className="hidden md:flex items-center gap-2 text-xs text-slate-400">
                        <span><strong className="text-slate-300 font-semibold">الفرع:</strong> {openSession.branch?.name}</span>
                        <span className="text-slate-600">•</span>
                        <span><strong className="text-slate-300 font-semibold">المستودع:</strong> {openSession.warehouse?.name}</span>
                        <span className="text-slate-600">•</span>
                        <span><strong className="text-slate-300 font-semibold">الخزينة:</strong> {openSession.treasury?.name}</span>
                    </div>
                </div>

                {/* Left: Primary Quick Actions + Shift Dropdown + Close */}
                <div className="flex items-center gap-2">
                    <button
                        type="button"
                        onClick={resetCart}
                        title="فاتورة جديدة / مسح السلة (F9)"
                        className="flex items-center gap-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer"
                    >
                        <RotateCcw size={14} />
                        <span>فاتورة جديدة (F9)</span>
                    </button>

                    <button
                        type="button"
                        onClick={handleOpenHeldDrafts}
                        title="الفواتير المعلقة"
                        className={`flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer ${
                            heldCount > 0
                                ? 'bg-amber-500/15 border-amber-500/40 text-amber-300 hover:bg-amber-500/25'
                                : 'bg-slate-800 border-slate-700 text-slate-300 hover:bg-slate-700'
                        }`}
                    >
                        <PauseCircle size={14} />
                        <span>معلقة ({heldCount})</span>
                    </button>

                    {/* Shift Options Dropdown */}
                    <div className="relative">
                        <button
                            type="button"
                            onClick={() => setShowShiftMenu(prev => !prev)}
                            className="flex items-center gap-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer"
                        >
                            <span>خيارات الوردية</span>
                            <span className="text-[10px] opacity-75">▾</span>
                        </button>

                        {showShiftMenu && (
                            <>
                                <div className="fixed inset-0 z-20" onClick={() => setShowShiftMenu(false)} />
                                <div className="absolute left-0 mt-1.5 w-48 bg-white text-slate-700 rounded-xl shadow-lg border border-slate-200 py-1.5 z-30 text-xs font-semibold">
                                    <Link
                                        href="/sales/returns"
                                        onClick={() => setShowShiftMenu(false)}
                                        className="flex items-center gap-2 px-3.5 py-2 hover:bg-slate-50 text-rose-600 transition"
                                    >
                                        <RotateCcw size={14} />
                                        <span>استرجاع</span>
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() => { setShowShiftMenu(false); setIsCalculatorOpen(true); }}
                                        className="w-full flex items-center gap-2 px-3.5 py-2 hover:bg-slate-50 text-slate-700 transition text-right cursor-pointer"
                                    >
                                        <Calculator size={14} className="text-amber-500" />
                                        <span>حاسبة</span>
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => { setShowShiftMenu(false); alert('جدول المصروفات غير مفعل حالياً في قاعدة البيانات (مؤجل بقرار).'); }}
                                        className="w-full flex items-center gap-2 px-3.5 py-2 hover:bg-slate-50 text-slate-700 transition text-right cursor-pointer"
                                    >
                                        <DollarSign size={14} className="text-slate-500" />
                                        <span>المصروفات</span>
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => { setShowShiftMenu(false); setIsShiftSummaryModalOpen(true); }}
                                        className="w-full flex items-center gap-2 px-3.5 py-2 hover:bg-slate-50 text-slate-700 transition text-right cursor-pointer"
                                    >
                                        <FileText size={14} className="text-indigo-600" />
                                        <span>تفاصيل الوردية</span>
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => { setShowShiftMenu(false); handleOpenRecentSales(); }}
                                        className="w-full flex items-center gap-2 px-3.5 py-2 hover:bg-slate-50 text-slate-700 transition text-right cursor-pointer"
                                    >
                                        <History size={14} className="text-violet-600" />
                                        <span>العمليات الأخيرة</span>
                                    </button>
                                    <Link
                                        href="/sales/pos-list"
                                        onClick={() => setShowShiftMenu(false)}
                                        className="flex items-center gap-2 px-3.5 py-2 hover:bg-slate-50 text-slate-700 transition"
                                    >
                                        <Clock size={14} className="text-slate-500" />
                                        <span>السجل</span>
                                    </Link>
                                    <div className="my-1 border-t border-slate-100" />
                                    <button
                                        type="button"
                                        onClick={() => { setShowShiftMenu(false); toggleFullscreen(); }}
                                        className="w-full flex items-center gap-2 px-3.5 py-2 hover:bg-slate-50 text-slate-700 transition text-right cursor-pointer"
                                    >
                                        <Maximize2 size={14} className="text-slate-500" />
                                        <span>كامل الشاشة</span>
                                    </button>
                                </div>
                            </>
                        )}
                    </div>

                    <button
                        type="button"
                        onClick={() => setIsCloseSessionModalOpen(true)}
                        className="flex items-center gap-1.5 bg-rose-600/15 hover:bg-rose-600 text-rose-400 hover:text-white border border-rose-500/30 px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer"
                    >
                        <PowerOff size={14} />
                        <span>إغلاق الجلسة</span>
                    </button>
                </div>
            </header>

            {/* ------------------------------------------------------------- */}
            {/* Main Terminal Workspace (68% Products / 32% Cart)             */}
            {/* ------------------------------------------------------------- */}
            <div className="flex flex-1 overflow-hidden">

                {/* ========================================================= */}
                {/* Right Side: Search, Categories & Products Grid (68%)      */}
                {/* ========================================================= */}
                <div className="w-[68%] flex flex-col p-4 overflow-hidden border-l border-slate-200 bg-slate-50">
                    {/* Barcode & Search Bar + Hide Out of Stock Toggle */}
                    <form onSubmit={handleBarcodeSubmit} className="mb-3">
                        <div className="flex items-center gap-2">
                            <div className="relative flex-1">
                                <input
                                    ref={barcodeInputRef}
                                    type="text"
                                    value={searchQuery}
                                    onChange={e => setSearchQuery(e.target.value)}
                                    placeholder="امسح الباركود، أو السيريال/IMEI، أو ابحث بالاسم والرمز... (F3)"
                                    className="w-full h-11 pr-10 pl-4 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-800 placeholder:text-slate-400 shadow-xs focus:outline-none focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/15 transition"
                                />
                                <Search size={18} className="text-slate-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            </div>
                            <button
                                type="submit"
                                className="h-11 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm flex items-center gap-1.5 shadow-xs transition cursor-pointer shrink-0"
                            >
                                <Plus size={16} />
                                <span>إضافة</span>
                            </button>
                            <button
                                type="button"
                                onClick={() => setHideOutOfStock(prev => !prev)}
                                className={`h-11 px-3.5 rounded-xl border text-xs font-semibold flex items-center gap-2 transition cursor-pointer shrink-0 ${
                                    hideOutOfStock
                                        ? 'bg-slate-800 border-slate-800 text-white'
                                        : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'
                                }`}
                            >
                                <span className={`w-2 h-2 rounded-full ${hideOutOfStock ? 'bg-emerald-400' : 'bg-slate-300'}`} />
                                <span>إخفاء المنتجات المنتهية</span>
                            </button>
                        </div>
                    </form>

                    {/* Categories Filter Pills */}
                    <div className="flex items-center gap-2 overflow-x-auto pb-2 mb-3">
                        <button
                            type="button"
                            onClick={() => setSelectedCategory('all')}
                            className={`px-4 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition cursor-pointer border ${
                                selectedCategory === 'all'
                                    ? 'bg-slate-900 border-slate-900 text-white shadow-xs'
                                    : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'
                            }`}
                        >
                            الكل ({products.length})
                        </button>
                        {categories.map(cat => (
                            <button
                                key={cat.id}
                                type="button"
                                onClick={() => setSelectedCategory(cat.id)}
                                className={`px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition cursor-pointer border ${
                                    selectedCategory === cat.id
                                        ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs'
                                        : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'
                                }`}
                            >
                                {cat.name}
                            </button>
                        ))}
                    </div>

                    {/* Products Grid (4 columns) */}
                    <div className="flex-1 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 content-start pl-1">
                        {filteredProducts.map(p => {
                            const isSerial = p.tracking_type === 'serial';
                            const availableStock = Number(p.stock_balance) || 0;
                            const cartItem = cart.find(i => i.product.id === p.id);
                            const inCartQty = cartItem ? cartItem.quantity : 0;
                            const isOutOfStock = availableStock <= 0;

                            return (
                                <div
                                    key={p.id}
                                    onClick={() => !isOutOfStock && addToCart(p)}
                                    className={`relative bg-white rounded-xl p-3.5 border border-slate-200 flex flex-col justify-between min-h-[126px] transition-all shadow-xs ${
                                        isOutOfStock
                                            ? 'opacity-60 cursor-not-allowed bg-slate-50/70'
                                            : 'cursor-pointer hover:border-indigo-300 hover:shadow-sm'
                                    } ${inCartQty > 0 ? 'ring-2 ring-indigo-600 border-indigo-600' : ''}`}
                                >
                                    {inCartQty > 0 && (
                                        <span className="absolute top-2.5 left-2.5 bg-indigo-600 text-white rounded-full px-2 py-0.5 text-[11px] font-bold shadow-xs">
                                            {inCartQty}
                                        </span>
                                    )}

                                    <div>
                                        <div className="flex items-center gap-1.5 mb-1.5">
                                            {isSerial && (
                                                <span className="text-[10px] bg-indigo-50 text-indigo-700 px-1.5 py-0.5 rounded font-bold">
                                                    سيريال
                                                </span>
                                            )}
                                            <span className="text-[11px] text-slate-400 font-mono truncate">
                                                {p.sku || p.barcode || '—'}
                                            </span>
                                        </div>

                                        <h3 className="text-sm font-bold text-slate-800 leading-snug line-clamp-2">
                                            {p.name}
                                        </h3>
                                    </div>

                                    <div className="mt-3 pt-2 border-t border-slate-100 flex items-baseline justify-between">
                                        <span className="text-base font-extrabold text-slate-900 font-mono">
                                            {Number(p.selling_price).toFixed(2)}
                                            <span className="text-[11px] font-semibold text-slate-500 mr-1 font-sans">ر.س</span>
                                        </span>
                                        <span className={`text-[11px] font-semibold px-2 py-0.5 rounded-full ${
                                            isOutOfStock
                                                ? 'bg-slate-100 text-slate-500'
                                                : availableStock <= 3
                                                ? 'bg-amber-50 text-amber-700'
                                                : 'bg-emerald-50 text-emerald-700'
                                        }`}>
                                            {isOutOfStock ? 'نفد' : `${availableStock} متاح`}
                                        </span>
                                    </div>
                                </div>
                            );
                        })}

                        {filteredProducts.length === 0 && (
                            <div className="col-span-full py-12 px-4 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
                                <AlertCircle size={32} className="mx-auto mb-2 text-slate-300" />
                                <p className="text-sm font-semibold">لا توجد منتجات مطابقة للبحث أو التصنيف</p>
                            </div>
                        )}
                    </div>
                </div>

                {/* ========================================================= */}
                {/* Left Side: Live POS Cart & Settlement Panel (32%)         */}
                {/* ========================================================= */}
                <div className="w-[32%] min-w-[360px] bg-white flex flex-col border-r border-slate-200 shadow-xs">
                    {/* Customer Live Search & Collapsible Extra Options */}
                    <div className="p-3.5 border-b border-slate-200 bg-slate-50/70 space-y-2.5">
                        {/* Customer Row */}
                        <div className="relative">
                            {!isCustomerSearchOpen ? (
                                <div className="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setIsCustomerSearchOpen(true);
                                            setCustomerSearchQuery('');
                                            setCustomerSearchResults(customerList);
                                        }}
                                        className="flex-1 h-10 px-3 rounded-xl border border-slate-200 bg-white hover:border-indigo-300 flex items-center justify-between text-right transition cursor-pointer"
                                    >
                                        <span className="text-xs font-bold text-slate-800 truncate">
                                            {selectedCustomer ? selectedCustomer.name : 'عميل نقدي عام - Walk-in Customer'}
                                        </span>
                                        <Search size={15} className="text-slate-400 shrink-0 mr-2" />
                                    </button>

                                    {selectedCustomer && (
                                        <button
                                            type="button"
                                            onClick={() => setSelectedCustomer(null)}
                                            title="إعادة تعيين إلى عميل نقدي عام"
                                            className="w-10 h-10 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:text-rose-600 text-slate-500 flex items-center justify-center transition cursor-pointer shrink-0"
                                        >
                                            <X size={16} />
                                        </button>
                                    )}

                                    {selectedCustomer && (
                                        <button
                                            type="button"
                                            onClick={() => setShowCustomerPreview(true)}
                                            title="فحص ومعاينة تفاصيل ورصيد العميل"
                                            className="w-10 h-10 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 flex items-center justify-center transition cursor-pointer shrink-0"
                                        >
                                            <Eye size={16} />
                                        </button>
                                    )}

                                    {canCreateContact && (
                                        <button
                                            type="button"
                                            onClick={() => setShowQuickCustomerModal(true)}
                                            title="إضافة عميل جديد سريع"
                                            className="w-10 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white flex items-center justify-center shadow-xs transition cursor-pointer shrink-0"
                                        >
                                            <Plus size={18} />
                                        </button>
                                    )}
                                </div>
                            ) : (
                                <div className="relative">
                                    <div className="flex items-center gap-1.5">
                                        <div className="relative flex-1">
                                            <input
                                                type="text"
                                                autoFocus
                                                value={customerSearchQuery}
                                                onChange={e => setCustomerSearchQuery(e.target.value)}
                                                placeholder="ابحث بالاسم، رقم الجوال، أو الرمز..."
                                                className="w-full h-10 pr-9 pl-8 rounded-xl border border-indigo-500 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                            />
                                            <Search size={15} className="text-indigo-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                            {isSearchingCustomers ? (
                                                <span className="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 border-2 border-indigo-600 border-t-transparent rounded-full animate-spin" />
                                            ) : (
                                                <button
                                                    type="button"
                                                    onClick={() => setIsCustomerSearchOpen(false)}
                                                    className="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                                                >
                                                    <X size={15} />
                                                </button>
                                            )}
                                        </div>
                                    </div>

                                    {/* Live Search Dropdown */}
                                    <div className="absolute right-0 left-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto z-30 divide-y divide-slate-100">
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setSelectedCustomer(null);
                                                setIsCustomerSearchOpen(false);
                                            }}
                                            className="w-full px-3.5 py-2.5 text-right hover:bg-slate-50 flex items-center justify-between text-xs font-bold text-slate-700 cursor-pointer"
                                        >
                                            <span>عميل نقدي عام - Walk-in Customer</span>
                                            <span className="text-[10px] text-slate-400">افتراضي</span>
                                        </button>

                                        {customerSearchResults.map(c => (
                                            <button
                                                key={c.id}
                                                type="button"
                                                onClick={() => {
                                                    setSelectedCustomer(c);
                                                    setIsCustomerSearchOpen(false);
                                                }}
                                                className="w-full px-3.5 py-2.5 text-right hover:bg-indigo-50/60 flex items-center justify-between transition cursor-pointer"
                                            >
                                                <div>
                                                    <div className="text-xs font-bold text-slate-800">{c.name}</div>
                                                    {c.phone && <div className="text-[11px] text-slate-500 font-mono">{c.phone}</div>}
                                                </div>
                                                {(c.balance !== undefined || c.credit_limit) && (
                                                    <span className="text-[11px] font-mono font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-full">
                                                        {c.balance !== undefined ? `${Number(c.balance).toFixed(2)} ر.س` : `سقف: ${Number(c.credit_limit).toFixed(2)}`}
                                                    </span>
                                                )}
                                            </button>
                                        ))}

                                        {!isSearchingCustomers && customerSearchResults.length === 0 && customerSearchQuery.trim() !== '' && (
                                            <div className="p-3 text-center space-y-2">
                                                <p className="text-xs text-slate-500">لا توجد نتائج مطابقة</p>
                                                {canCreateContact && (
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            setQuickCustomerForm(prev => ({ ...prev, name: customerSearchQuery.trim() }));
                                                            setIsCustomerSearchOpen(false);
                                                            setShowQuickCustomerModal(true);
                                                        }}
                                                        className="w-full py-2 px-3 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition cursor-pointer"
                                                    >
                                                        + إضافة عميل جديد بهذا الاسم ({customerSearchQuery.trim()})
                                                    </button>
                                                )}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            )}
                        </div>

                        {/* Collapsible Extra Options */}
                        <div>
                            <button
                                type="button"
                                onClick={() => setShowExtraOptions(prev => !prev)}
                                className="w-full flex items-center justify-between text-xs font-semibold text-slate-600 hover:text-slate-900 py-1 px-1 transition cursor-pointer"
                            >
                                <span>خيارات إضافية ▾</span>
                                <span className="text-[11px] text-slate-400">
                                    {showExtraOptions ? 'إخفاء' : 'المندوب، الشحن، مجموعة السعر'}
                                </span>
                            </button>

                            {showExtraOptions && (
                                <div className="grid grid-cols-3 gap-1.5 mt-1.5 pt-1.5 border-t border-slate-200/70">
                                    <select
                                        value={representativeId}
                                        onChange={e => setRepresentativeId(e.target.value)}
                                        className="w-full h-8 px-2 rounded-lg border border-slate-200 bg-white text-[11px] font-semibold text-slate-700 focus:outline-none focus:border-indigo-500"
                                    >
                                        <option value="">المندوب (اختياري)</option>
                                        {representatives.map(rep => (
                                            <option key={rep.id} value={rep.id}>{rep.name}</option>
                                        ))}
                                    </select>

                                    <select
                                        value={shippingCompanyId}
                                        onChange={e => setShippingCompanyId(e.target.value)}
                                        className="w-full h-8 px-2 rounded-lg border border-slate-200 bg-white text-[11px] font-semibold text-slate-700 focus:outline-none focus:border-indigo-500"
                                    >
                                        <option value="">شركة الشحن</option>
                                        {shippingCompanies.map(sc => (
                                            <option key={sc.id} value={sc.id}>{sc.name}</option>
                                        ))}
                                    </select>

                                    <select
                                        value={sellingPriceGroupId}
                                        onChange={e => setSellingPriceGroupId(e.target.value)}
                                        className="w-full h-8 px-2 rounded-lg border border-slate-200 bg-white text-[11px] font-semibold text-slate-700 focus:outline-none focus:border-indigo-500"
                                    >
                                        <option value="">مجموعة السعر</option>
                                        {sellingPriceGroups.map(spg => (
                                            <option key={spg.id} value={spg.id}>{spg.name}</option>
                                        ))}
                                    </select>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Cart Items List */}
                    <div style={{ flex: 1, overflowY: 'auto', padding: '10px 14px' }}>
                        {cart.length === 0 ? (
                            <div style={{
                                height: '100%', display: 'flex', flexDirection: 'column',
                                alignItems: 'center', justifyContent: 'center', color: '#94a3b8',
                            }}>
                                <ShoppingCart size={44} strokeWidth={1.5} style={{ marginBottom: '10px' }} />
                                <p style={{ fontSize: '14px', fontWeight: 600, margin: 0 }}>السلة فارغة</p>
                                <p style={{ fontSize: '12px', margin: '4px 0 0' }}>امسح بالباركود أو اختر من قائمة المنتجات</p>
                            </div>
                        ) : (
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                                {cart.map((item, idx) => {
                                    const isSerial = item.product.tracking_type === 'serial';
                                    const rawTotal = item.unitPrice * item.quantity;
                                    let lineDisc = 0;
                                    if (item.discountType === 'percentage') {
                                        lineDisc = (rawTotal * item.discountValue) / 100;
                                    } else if (item.discountType === 'fixed') {
                                        lineDisc = item.discountValue;
                                    }
                                    const lineNet = Math.max(0, rawTotal - lineDisc);

                                    return (
                                        <div
                                            key={idx}
                                            style={{
                                                border: '1px solid #e2e8f0', borderRadius: '10px',
                                                padding: '8px 10px', background: '#f8fafc',
                                            }}
                                        >
                                            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '6px' }}>
                                                <div>
                                                    <h4 style={{ margin: 0, fontSize: '13px', fontWeight: 700, color: '#1e293b' }}>
                                                        {item.product.name}
                                                    </h4>
                                                    <span style={{ fontSize: '11px', color: '#64748b' }}>
                                                        {item.unitPrice.toFixed(2)} ر.س / {item.product.unit?.name || 'وحدة'}
                                                    </span>
                                                </div>

                                                <button
                                                    type="button"
                                                    onClick={() => removeFromCart(idx)}
                                                    style={{
                                                        border: 'none', background: 'transparent',
                                                        color: '#ef4444', cursor: 'pointer', padding: '2px',
                                                    }}
                                                >
                                                    <Trash2 size={15} />
                                                </button>
                                            </div>

                                            {/* Quantity, Serials and Price Row */}
                                            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '6px' }}>
                                                {/* Qty controls */}
                                                <div style={{ display: 'flex', alignItems: 'center', background: '#fff', borderRadius: '6px', border: '1px solid #cbd5e1' }}>
                                                    <button
                                                        type="button"
                                                        onClick={() => updateQuantity(idx, -1)}
                                                        style={{ border: 'none', background: 'transparent', padding: '4px 8px', cursor: 'pointer' }}
                                                    >
                                                        <Minus size={13} />
                                                    </button>
                                                    <span style={{ fontSize: '13px', fontWeight: 700, minWidth: '24px', textAlign: 'center' }}>
                                                        {item.quantity}
                                                    </span>
                                                    <button
                                                        type="button"
                                                        onClick={() => updateQuantity(idx, 1)}
                                                        style={{ border: 'none', background: 'transparent', padding: '4px 8px', cursor: 'pointer' }}
                                                    >
                                                        <Plus size={13} />
                                                    </button>
                                                </div>

                                                {/* Serial button if serial item */}
                                                {isSerial && (
                                                    <button
                                                        type="button"
                                                        onClick={() => openSerialModal(idx)}
                                                        style={{
                                                            fontSize: '11px', fontWeight: 600, padding: '5px 8px',
                                                            borderRadius: '6px', border: '1px solid',
                                                            borderColor: item.selectedSerials.length === item.quantity ? '#10b981' : '#f59e0b',
                                                            background: item.selectedSerials.length === item.quantity ? '#ecfdf5' : '#fffbeb',
                                                            color: item.selectedSerials.length === item.quantity ? '#047857' : '#b45309',
                                                            display: 'flex', alignItems: 'center', gap: '4px', cursor: 'pointer',
                                                        }}
                                                    >
                                                        <Smartphone size={13} />
                                                        {item.selectedSerials.length === item.quantity
                                                            ? `تم (${item.selectedSerials.length})`
                                                            : `اختر (${item.selectedSerials.length}/${item.quantity})`}
                                                    </button>
                                                )}

                                                <div style={{ textAlign: 'left', fontWeight: 800, fontSize: '14px', color: '#0f172a' }}>
                                                    {lineNet.toFixed(2)} <span style={{ fontSize: '11px', color: '#64748b' }}>ر.س</span>
                                                </div>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </div>

                    {/* Cart Summary Header Strip */}
                    <div style={{
                        padding: '10px 14px', borderTop: '1px solid #e2e8f0', background: '#f8fafc',
                        fontSize: '12px',
                    }}>
                        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: '8px' }}>
                            <div style={{
                                display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                                background: '#fff', padding: '6px 10px', borderRadius: '6px', border: '1px solid #e2e8f0',
                            }}>
                                <span style={{ color: '#64748b', fontSize: '11px' }}>المجموع الفرعي:</span>
                                <strong style={{ color: '#0f172a', fontFamily: 'monospace' }}>{subtotal.toFixed(2)} ر.س</strong>
                            </div>

                            <div style={{
                                display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                                background: '#fff', padding: '6px 10px', borderRadius: '6px', border: '1px solid #e2e8f0',
                            }}>
                                <span style={{ color: '#64748b', fontSize: '11px' }}>الضريبة:</span>
                                <strong style={{ color: '#0f172a', fontFamily: 'monospace' }}>{taxTotal.toFixed(2)} ر.س</strong>
                            </div>

                            {/* Discount selector & input */}
                            <div style={{
                                display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                                background: '#fff', padding: '5px 8px', borderRadius: '6px', border: '1px solid #e2e8f0',
                            }}>
                                <span style={{ color: '#64748b', fontSize: '11px' }}>الخصم:</span>
                                {userCanDiscount ? (
                                    <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                                        <select
                                            value={headerDiscountType}
                                            onChange={e => setHeaderDiscountType(e.target.value)}
                                            style={{ fontSize: '11px', padding: '2px 4px', borderRadius: '4px', border: '1px solid #cbd5e1', background: '#fff' }}
                                        >
                                            <option value="none">بدون</option>
                                            <option value="fixed">مبلغ</option>
                                            <option value="percentage">%</option>
                                        </select>
                                        {headerDiscountType !== 'none' && (
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={headerDiscountValue}
                                                onChange={e => setHeaderDiscountValue(e.target.value)}
                                                style={{ width: '50px', fontSize: '11px', padding: '2px 4px', borderRadius: '4px', border: '1px solid #cbd5e1', textAlign: 'center' }}
                                            />
                                        )}
                                    </div>
                                ) : (
                                    <span style={{ fontSize: '11px', color: '#94a3b8' }}>بدون</span>
                                )}
                            </div>

                            {/* Shipping input */}
                            <div style={{
                                display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                                background: '#fff', padding: '5px 8px', borderRadius: '6px', border: '1px solid #e2e8f0',
                            }}>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                                    <Truck size={13} color="#64748b" />
                                    <span style={{ color: '#64748b', fontSize: '11px' }}>الشحن (+):</span>
                                </div>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={shippingAmount}
                                    onChange={e => setShippingAmount(e.target.value)}
                                    placeholder="0.00"
                                    style={{ width: '55px', fontSize: '11px', padding: '2px 4px', borderRadius: '4px', border: '1px solid #cbd5e1', textAlign: 'center' }}
                                />
                            </div>
                        </div>
                    </div>

                    {/* ========================================================= */}
                    {/* Bottom Dock: Summary Box & 9 Dock Action Buttons          */}
                    {/* ========================================================= */}
                    <div style={{
                        background: '#0f172a', color: '#fff', padding: '10px 14px',
                        borderTop: '2px solid #1e293b',
                    }}>
                        {/* Summary Bar & Prominent Total Payable */}
                        <div style={{
                            display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                            marginBottom: '10px', background: '#1e293b', padding: '8px 12px',
                            borderRadius: '10px',
                        }}>
                            <div style={{ display: 'flex', gap: '14px', fontSize: '12px', color: '#94a3b8' }}>
                                <span>عناصر: <strong style={{ color: '#fff' }}>{totalItemsCount}</strong></span>
                                <span>الخصم (-): <strong style={{ color: '#f87171' }}>{(totalLineDiscounts + headerDiscountAmount).toFixed(2)}</strong></span>
                                <span>المجموع: <strong style={{ color: '#fff' }}>{subtotal.toFixed(2)}</strong></span>
                            </div>

                            {/* Prominent Total Payable Box */}
                            <div style={{
                                background: 'linear-gradient(135deg, #059669, #10b981)',
                                padding: '6px 14px', borderRadius: '8px', textAlign: 'left',
                                boxShadow: '0 2px 8px rgba(16, 185, 129, 0.3)',
                            }}>
                                <span style={{ fontSize: '10px', color: '#d1fae5', display: 'block', textTransform: 'uppercase', fontWeight: 700 }}>
                                    المبلغ المستحق (Total Payable)
                                </span>
                                <span style={{ fontSize: '18px', fontWeight: 900, color: '#fff' }}>
                                    {grandTotal.toFixed(2)} <span style={{ fontSize: '12px' }}>ر.س</span>
                                </span>
                            </div>
                        </div>

                        {/* 9 Colorful Dock Action Buttons */}
                        <div style={{
                            display: 'grid', gridTemplateColumns: 'repeat(5, 1fr)', gap: '6px',
                        }}>
                            {/* 1. مسودة (Draft) */}
                            {userPerms?.pos_draft !== false && (
                            <button
                                type="button"
                                disabled={cart.length === 0}
                                onClick={handleSaveDraft}
                                title="حفظ كمسودة (F6)"
                                style={{
                                    height: '36px', borderRadius: '8px', border: 'none',
                                    background: '#d97706', color: '#fff', fontSize: '11px', fontWeight: 700,
                                    cursor: cart.length === 0 ? 'not-allowed' : 'pointer',
                                    opacity: cart.length === 0 ? 0.6 : 1, textAlign: 'center',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                                    boxShadow: '0 1px 2px rgba(0,0,0,0.2)',
                                }}
                            >
                                مسودة (F6)
                            </button>
                            )}

                            {/* 2. عرض سعر (Quotation) */}
                            {userPerms?.pos_quotation !== false && (
                            <button
                                type="button"
                                disabled={cart.length === 0}
                                onClick={handleSaveQuotation}
                                title="تحويل لعرض سعر (F7)"
                                style={{
                                    height: '36px', borderRadius: '8px', border: 'none',
                                    background: '#7c3aed', color: '#fff', fontSize: '11px', fontWeight: 700,
                                    cursor: cart.length === 0 ? 'not-allowed' : 'pointer',
                                    opacity: cart.length === 0 ? 0.6 : 1, textAlign: 'center',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                                    boxShadow: '0 1px 2px rgba(0,0,0,0.2)',
                                }}
                            >
                                عرض سعر (F7)
                            </button>
                            )}

                            {/* 3. تعليق (Hold) */}
                            {userPerms?.pos_hold !== false && (
                            <button
                                type="button"
                                disabled={cart.length === 0}
                                onClick={handleHoldCart}
                                title="تعليق الفاتورة لاستئنافها لاحقاً (F8)"
                                style={{
                                    height: '36px', borderRadius: '8px', border: 'none',
                                    background: '#ea580c', color: '#fff', fontSize: '11px', fontWeight: 700,
                                    cursor: cart.length === 0 ? 'not-allowed' : 'pointer',
                                    opacity: cart.length === 0 ? 0.6 : 1, textAlign: 'center',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                                    boxShadow: '0 1px 2px rgba(0,0,0,0.2)',
                                }}
                            >
                                تعليق (F8)
                            </button>
                            )}

                            {/* 4. بطاقة (Card / Mada) */}
                            {userPerms?.pos_card !== false && (
                            <button
                                type="button"
                                disabled={cart.length === 0}
                                onClick={handleCardCheckout}
                                title="دفع سريع بالشبكة/البطاقة"
                                style={{
                                    height: '36px', borderRadius: '8px', border: 'none',
                                    background: '#2563eb', color: '#fff', fontSize: '11px', fontWeight: 700,
                                    cursor: cart.length === 0 ? 'not-allowed' : 'pointer',
                                    opacity: cart.length === 0 ? 0.6 : 1, textAlign: 'center',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                                    boxShadow: '0 1px 2px rgba(0,0,0,0.2)',
                                }}
                            >
                                بطاقة
                            </button>
                            )}

                            {/* 5. بيع أجل (Credit Sale) */}
                            {userPerms?.pos_credit_sale !== false && (
                            <button
                                type="button"
                                disabled={cart.length === 0}
                                onClick={handleCreditCheckout}
                                title="بيع آجل على حساب العميل"
                                style={{
                                    height: '36px', borderRadius: '8px', border: 'none',
                                    background: '#e11d48', color: '#fff', fontSize: '11px', fontWeight: 700,
                                    cursor: cart.length === 0 ? 'not-allowed' : 'pointer',
                                    opacity: cart.length === 0 ? 0.6 : 1, textAlign: 'center',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                                    boxShadow: '0 1px 2px rgba(0,0,0,0.2)',
                                }}
                            >
                                بيع آجل
                            </button>
                            )}

                            {/* 6. دفع متعدد (Multiple Pay Modal F2) */}
                            <button
                                type="button"
                                disabled={cart.length === 0}
                                onClick={openPaymentModal}
                                title="دفع متعدد / تفصيل طرق السداد (F2)"
                                style={{
                                    gridColumn: 'span 2', height: '38px', borderRadius: '8px', border: 'none',
                                    background: 'linear-gradient(135deg, #0d9488, #059669)', color: '#fff',
                                    fontSize: '12px', fontWeight: 800,
                                    cursor: cart.length === 0 ? 'not-allowed' : 'pointer',
                                    opacity: cart.length === 0 ? 0.6 : 1, textAlign: 'center',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                                    boxShadow: '0 1px 3px rgba(13,148,136,0.3)',
                                }}
                            >
                                دفع متعدد (F2)
                            </button>

                            {/* 7. كاش (Cash) */}
                            <button
                                type="button"
                                disabled={cart.length === 0}
                                onClick={handleCashCheckout}
                                title="دفع سريع كاش/نقداً"
                                style={{
                                    height: '38px', borderRadius: '8px', border: 'none',
                                    background: '#16a34a', color: '#fff', fontSize: '12px', fontWeight: 800,
                                    cursor: cart.length === 0 ? 'not-allowed' : 'pointer',
                                    opacity: cart.length === 0 ? 0.6 : 1, textAlign: 'center',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                                    boxShadow: '0 1px 3px rgba(22,163,74,0.3)',
                                }}
                            >
                                كاش
                            </button>

                            {/* 8. إلغاء (Cancel / Reset) */}
                            <button
                                type="button"
                                onClick={resetCart}
                                title="إلغاء وتفريغ السلة (F1)"
                                style={{
                                    height: '38px', borderRadius: '8px', border: 'none',
                                    background: '#475569', color: '#fff', fontSize: '11px', fontWeight: 700,
                                    cursor: 'pointer', textAlign: 'center',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                                }}
                            >
                                إلغاء (F1)
                            </button>

                            {/* 9. العمليات الأخيرة (Recent transactions) */}
                            <button
                                type="button"
                                onClick={handleOpenRecentSales}
                                title="استعراض آخر العمليات"
                                style={{
                                    height: '38px', borderRadius: '8px', border: 'none',
                                    background: '#334155', color: '#93c5fd', fontSize: '11px', fontWeight: 700,
                                    cursor: 'pointer', textAlign: 'center',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                                }}
                            >
                                الأخيرة
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {/* ============================================================= */}
            {/* MODAL 1: Serial Selection Modal                               */}
            {/* ============================================================= */}
            {isSerialModalOpen && activeCartIndexForSerial !== null && (
                <div style={{
                    position: 'fixed', inset: 0, background: 'rgba(15, 23, 42, 0.65)',
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                    zIndex: 50, backdropFilter: 'blur(4px)',
                }}>
                    <div style={{
                        background: '#fff', borderRadius: '18px', width: '90%', maxWidth: '580px',
                        maxHeight: '85vh', display: 'flex', flexDirection: 'column',
                        overflow: 'hidden', boxShadow: '0 20px 40px rgba(0,0,0,0.2)',
                    }}>
                        <div style={{
                            padding: '16px 20px', borderBottom: '1px solid #e2e8f0',
                            display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                        }}>
                            <div>
                                <h3 style={{ margin: 0, fontSize: '17px', fontWeight: 700, color: '#1e293b' }}>
                                    تحديد السيريال / IMEI للأجهزة
                                </h3>
                                <p style={{ margin: '4px 0 0', fontSize: '13px', color: '#64748b' }}>
                                    المنتج: {cart[activeCartIndexForSerial]?.product?.name} (المطلوب: {cart[activeCartIndexForSerial]?.quantity})
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setIsSerialModalOpen(false)}
                                style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: '#64748b' }}
                            >
                                <X size={20} />
                            </button>
                        </div>

                        {/* Search in Serials */}
                        <div style={{ padding: '12px 20px', borderBottom: '1px solid #f1f5f9' }}>
                            <input
                                type="text"
                                value={serialSearchQuery}
                                onChange={e => setSerialSearchQuery(e.target.value)}
                                placeholder="ابحث برقم السيريال أو IMEI..."
                                style={{
                                    width: '100%', padding: '10px 14px', borderRadius: '8px',
                                    border: '1px solid #cbd5e1', fontSize: '14px',
                                    boxSizing: 'border-box',
                                }}
                            />
                        </div>

                        {/* Serials List */}
                        <div style={{ flex: 1, overflowY: 'auto', padding: '16px 20px' }}>
                            <div style={{ display: 'grid', gridTemplateColumns: '1fr', gap: '8px' }}>
                                {(cart[activeCartIndexForSerial]?.product?.available_serials || [])
                                    .filter(s => {
                                        const q = serialSearchQuery.trim().toLowerCase();
                                        return !q ||
                                            s.serial_number?.toLowerCase().includes(q) ||
                                            s.imei1?.includes(q) ||
                                            s.imei2?.includes(q);
                                    })
                                    .map(s => {
                                        const isSelected = cart[activeCartIndexForSerial]?.selectedSerials.includes(s.id);
                                        return (
                                            <div
                                                key={s.id}
                                                onClick={() => toggleSerialSelection(s.id)}
                                                style={{
                                                    padding: '12px 16px', borderRadius: '10px',
                                                    border: '2px solid',
                                                    borderColor: isSelected ? '#4f46e5' : '#e2e8f0',
                                                    background: isSelected ? '#eef2ff' : '#fff',
                                                    cursor: 'pointer', display: 'flex',
                                                    alignItems: 'center', justifyContent: 'space-between',
                                                }}
                                            >
                                                <div>
                                                    <div style={{ fontWeight: 700, fontSize: '14px', color: '#1e293b' }}>
                                                        SN: {s.serial_number}
                                                    </div>
                                                    {(s.imei1 || s.imei2) && (
                                                        <div style={{ fontSize: '12px', color: '#64748b', marginTop: '2px' }}>
                                                            {s.imei1 && <span>IMEI1: {s.imei1} </span>}
                                                            {s.imei2 && <span>• IMEI2: {s.imei2}</span>}
                                                        </div>
                                                    )}
                                                </div>

                                                <div style={{
                                                    width: '22px', height: '22px', borderRadius: '6px',
                                                    border: isSelected ? 'none' : '2px solid #cbd5e1',
                                                    background: isSelected ? '#4f46e5' : '#fff',
                                                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                                                }}>
                                                    {isSelected && <CheckCircle2 size={16} color="#fff" />}
                                                </div>
                                            </div>
                                        );
                                    })}
                            </div>
                        </div>

                        <div style={{
                            padding: '14px 20px', borderTop: '1px solid #e2e8f0', background: '#f8fafc',
                            display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                        }}>
                            <span style={{ fontSize: '13px', fontWeight: 600, color: '#334155' }}>
                                تم اختيار {cart[activeCartIndexForSerial]?.selectedSerials.length} من أصل {cart[activeCartIndexForSerial]?.quantity}
                            </span>
                            <button
                                type="button"
                                onClick={() => setIsSerialModalOpen(false)}
                                style={{
                                    padding: '8px 20px', borderRadius: '8px', background: '#0f172a',
                                    color: '#fff', border: 'none', fontWeight: 600, fontSize: '14px',
                                    cursor: 'pointer',
                                }}
                            >
                                اعتماد واغلاق
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ============================================================= */}
            {/* MODAL 2: Payment Settlement Modal (Multi-Payment F2)           */}
            {/* ============================================================= */}
            {isPaymentModalOpen && (
                <div style={{
                    position: 'fixed', inset: 0, background: 'rgba(15, 23, 42, 0.65)',
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                    zIndex: 50, backdropFilter: 'blur(4px)',
                }}>
                    <div style={{
                        background: '#fff', borderRadius: '20px', width: '90%', maxWidth: '640px',
                        maxHeight: '90vh', display: 'flex', flexDirection: 'column',
                        overflow: 'hidden', boxShadow: '0 25px 50px rgba(0,0,0,0.25)',
                    }}>
                        {/* Header */}
                        <div style={{
                            padding: '18px 24px', borderBottom: '1px solid #e2e8f0',
                            display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                            background: '#f8fafc',
                        }}>
                            <div>
                                <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 800, color: '#0f172a' }}>
                                    تسوية ودفع الفاتورة
                                </h3>
                                <p style={{ margin: '4px 0 0', fontSize: '13px', color: '#64748b' }}>
                                    المطلوب سداده: <strong style={{ color: '#4f46e5' }}>{grandTotal.toFixed(2)} ر.س</strong>
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setIsPaymentModalOpen(false)}
                                style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: '#64748b' }}
                            >
                                <X size={22} />
                            </button>
                        </div>

                        {/* Body */}
                        <div style={{ flex: 1, overflowY: 'auto', padding: '20px 24px' }}>
                            {checkoutError && (
                                <div style={{
                                    padding: '12px 16px', borderRadius: '10px', background: '#fef2f2',
                                    border: '1px solid #fecaca', color: '#dc2626', fontSize: '14px',
                                    fontWeight: 600, marginBottom: '16px', display: 'flex', alignItems: 'center', gap: '8px',
                                }}>
                                    <AlertCircle size={18} />
                                    {checkoutError}
                                </div>
                            )}

                            {/* Split Rows */}
                            <div style={{ marginBottom: '16px' }}>
                                <label style={{ display: 'block', fontSize: '14px', fontWeight: 700, color: '#334155', marginBottom: '8px' }}>
                                    طرق الدفع والتجزئة:
                                </label>
                                <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
                                    {paymentSplits.map((split, i) => {
                                        const selectedMethod = paymentMethods.find(m => String(m.id) === String(split.payment_method_id));
                                        const isCardOrBank = selectedMethod?.type === 'network' || selectedMethod?.type === 'card' || selectedMethod?.type === 'bank';

                                        return (
                                            <div key={i} style={{ display: 'flex', flexDirection: 'column', gap: '6px', background: '#f8fafc', padding: '10px', borderRadius: '10px', border: '1px solid #e2e8f0' }}>
                                                <div style={{ display: 'flex', gap: '10px', alignItems: 'center' }}>
                                                    <select
                                                        value={split.payment_method_id}
                                                        onChange={e => updatePaymentSplit(i, 'payment_method_id', e.target.value)}
                                                        style={{
                                                            flex: 1, padding: '10px 12px', borderRadius: '10px',
                                                            border: '1px solid #cbd5e1', fontSize: '14px', fontWeight: 600,
                                                            background: '#fff',
                                                        }}
                                                    >
                                                        {paymentMethods.map(m => (
                                                            <option key={m.id} value={m.id}>
                                                                {m.name} ({m.type === 'cash' ? 'نقدي' : m.type === 'network' ? 'شبكة/مدى' : m.type === 'credit' ? 'آجل' : m.type})
                                                            </option>
                                                        ))}
                                                    </select>

                                                    <div style={{ position: 'relative', width: '150px' }}>
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            value={split.amount}
                                                            onChange={e => updatePaymentSplit(i, 'amount', e.target.value)}
                                                            style={{
                                                                width: '100%', padding: '10px 12px 10px 32px', borderRadius: '10px',
                                                                border: '1px solid #cbd5e1', fontSize: '15px', fontWeight: 700,
                                                                textAlign: 'center', boxSizing: 'border-box', background: '#fff',
                                                            }}
                                                        />
                                                        <span style={{ position: 'absolute', left: '10px', top: '50%', transform: 'translateY(-50%)', fontSize: '11px', color: '#94a3b8' }}>
                                                            ر.س
                                                        </span>
                                                    </div>

                                                    {paymentSplits.length > 1 && (
                                                        <button
                                                            type="button"
                                                            onClick={() => removePaymentSplit(i)}
                                                            style={{ border: 'none', background: 'transparent', color: '#ef4444', cursor: 'pointer', padding: '6px' }}
                                                        >
                                                            <Trash2 size={16} />
                                                        </button>
                                                    )}
                                                </div>

                                                {isCardOrBank && (
                                                    <input
                                                        type="text"
                                                        value={split.reference || ''}
                                                        onChange={e => updatePaymentSplit(i, 'reference', e.target.value)}
                                                        placeholder="رقم مرجع/تفويض العملية أو جهاز نقاط البيع POS (اختياري)"
                                                        style={{
                                                            width: '100%', padding: '6px 10px', borderRadius: '6px',
                                                            border: '1px solid #cbd5e1', fontSize: '12px', background: '#fff',
                                                            boxSizing: 'border-box',
                                                        }}
                                                    />
                                                )}
                                            </div>
                                        );
                                    })}
                                </div>

                                <button
                                    type="button"
                                    onClick={addPaymentSplit}
                                    style={{
                                        marginTop: '10px', padding: '6px 12px', borderRadius: '8px',
                                        border: '1px dashed #cbd5e1', background: '#f8fafc',
                                        fontSize: '13px', fontWeight: 600, color: '#4f46e5',
                                        cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '6px',
                                    }}
                                >
                                    <Plus size={14} />
                                    إضافة طريقة دفع أخرى (تقسيم)
                                </button>
                            </div>

                            {/* Quick Tender Buttons for Cash */}
                            {cashSplit && (
                                <div style={{
                                    background: '#f8fafc', borderRadius: '14px', padding: '14px',
                                    border: '1px solid #e2e8f0', marginBottom: '16px',
                                }}>
                                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
                                        <span style={{ fontSize: '13px', fontWeight: 600, color: '#475569' }}>
                                            المبلغ المستلم نقداً من العميل:
                                        </span>
                                        <input
                                            type="number"
                                            value={tenderedCash}
                                            onChange={e => setTenderedCash(e.target.value)}
                                            style={{
                                                width: '120px', padding: '6px 10px', borderRadius: '8px',
                                                border: '1px solid #cbd5e1', fontSize: '14px', fontWeight: 700,
                                                textAlign: 'center',
                                            }}
                                        />
                                    </div>

                                    {/* Quick cash denomination buttons */}
                                    <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
                                        {[
                                            { label: 'المطابق', val: grandTotal },
                                            { label: '50 ر.س', val: 50 },
                                            { label: '100 ر.س', val: 100 },
                                            { label: '200 ر.س', val: 200 },
                                            { label: '500 ر.س', val: 500 },
                                        ].map((btn, i) => (
                                            <button
                                                key={i}
                                                type="button"
                                                onClick={() => handleQuickCash(btn.val)}
                                                style={{
                                                    padding: '6px 14px', borderRadius: '8px', border: '1px solid #cbd5e1',
                                                    background: '#fff', fontSize: '13px', fontWeight: 600, cursor: 'pointer',
                                                }}
                                            >
                                                {btn.label}
                                            </button>
                                        ))}
                                    </div>

                                    <div style={{
                                        display: 'flex', justifyContent: 'space-between', marginTop: '10px',
                                        paddingTop: '8px', borderTop: '1px dashed #cbd5e1',
                                        fontSize: '14px', fontWeight: 700, color: '#047857',
                                    }}>
                                        <span>المتبقي للعميل (الباقي):</span>
                                        <span style={{ fontSize: '16px' }}>{changeDue.toFixed(2)} ر.س</span>
                                    </div>
                                </div>
                            )}

                            {/* Difference indicator */}
                            <div style={{
                                padding: '12px 16px', borderRadius: '10px',
                                background: Math.abs(splitDifference) < 0.01 ? '#ecfdf5' : '#fffbeb',
                                border: '1px solid',
                                borderColor: Math.abs(splitDifference) < 0.01 ? '#86efac' : '#fde68a',
                                display: 'flex', justifyContent: 'space-between', fontSize: '14px', fontWeight: 700,
                            }}>
                                <span>حالة التغطية:</span>
                                <span>
                                    {Math.abs(splitDifference) < 0.01
                                        ? 'مغطاة بالكامل ✓'
                                        : splitDifference > 0
                                            ? `متبقي: ${splitDifference.toFixed(2)} ر.س`
                                            : `فائض: ${Math.abs(splitDifference).toFixed(2)} ر.س`}
                                </span>
                            </div>
                        </div>

                        {/* Footer */}
                        <div style={{
                            padding: '16px 24px', borderTop: '1px solid #e2e8f0', background: '#f8fafc',
                            display: 'flex', gap: '12px',
                        }}>
                            <button
                                type="button"
                                onClick={() => setIsPaymentModalOpen(false)}
                                style={{
                                    padding: '12px 20px', borderRadius: '10px', border: '1px solid #cbd5e1',
                                    background: '#fff', color: '#475569', fontWeight: 600, fontSize: '14px',
                                    cursor: 'pointer',
                                }}
                            >
                                إلغاء
                            </button>

                            <button
                                type="button"
                                disabled={isSubmittingCheckout || Math.abs(splitDifference) > 0.05}
                                onClick={handleCheckout}
                                style={{
                                    flex: 1, padding: '12px 24px', borderRadius: '10px', border: 'none',
                                    background: isSubmittingCheckout || Math.abs(splitDifference) > 0.05
                                        ? '#cbd5e1'
                                        : 'linear-gradient(135deg, #10b981, #059669)',
                                    color: '#fff', fontWeight: 700, fontSize: '16px',
                                    cursor: isSubmittingCheckout || Math.abs(splitDifference) > 0.05 ? 'not-allowed' : 'pointer',
                                    display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px',
                                    boxShadow: '0 4px 12px rgba(16, 185, 129, 0.25)',
                                }}
                            >
                                <CheckCircle2 size={18} />
                                {isSubmittingCheckout ? 'جاري الحفظ والطباعة...' : 'تأكيد العملية وطباعة الإيصال'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ============================================================= */}
            {/* MODAL 3: Receipt Print Preview Modal (80mm Thermal Receipt)    */}
            {/* ============================================================= */}
            {isReceiptModalOpen && completedOrder && (
                <div style={{
                    position: 'fixed', inset: 0, background: 'rgba(15, 23, 42, 0.75)',
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                    zIndex: 60, backdropFilter: 'blur(4px)',
                }}>
                    <div style={{
                        background: '#fff', borderRadius: '16px', width: '360px',
                        maxHeight: '92vh', display: 'flex', flexDirection: 'column',
                        overflow: 'hidden', boxShadow: '0 25px 50px rgba(0,0,0,0.3)',
                    }}>
                        <div style={{
                            padding: '12px 16px', borderBottom: '1px solid #e2e8f0',
                            display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                            background: '#f8fafc',
                        }}>
                            <span style={{ fontSize: '14px', fontWeight: 700, color: '#16a34a' }}>
                                تم تسجيل الفاتورة بنجاح ✓
                            </span>
                            <button
                                type="button"
                                onClick={() => setIsReceiptModalOpen(false)}
                                style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: '#64748b' }}
                            >
                                <X size={18} />
                            </button>
                        </div>

                        {/* Printable Thermal Receipt (80mm style) */}
                        <div id="pos-thermal-receipt" style={{
                            flex: 1, overflowY: 'auto', padding: '16px',
                            fontFamily: 'monospace, sans-serif', fontSize: '12px',
                            color: '#000', background: '#fff',
                        }}>
                            <div style={{ textAlign: 'center', marginBottom: '12px' }}>
                                <h2 style={{ margin: '0 0 4px', fontSize: '16px', fontWeight: 900 }}>
                                    {business?.name || openSession?.branch?.name || 'نقطة البيع'}
                                </h2>
                                <p style={{ margin: '2px 0', fontSize: '11px', fontWeight: 700 }}>
                                    {business?.tax_number ? 'فاتورة ضريبية مبسطة' : 'إيصال بيع'}
                                </p>
                                {business?.tax_number && (
                                    <p style={{ margin: '2px 0', fontSize: '10px' }}>الرقم الضريبي: {business.tax_number}</p>
                                )}
                                <p style={{ margin: '2px 0', fontSize: '10px' }}>الفرع: {openSession.branch?.name}</p>
                            </div>

                            <div style={{ borderTop: '1px dashed #000', borderBottom: '1px dashed #000', padding: '6px 0', margin: '8px 0', fontSize: '11px' }}>
                                <div>رقم الفاتورة: <strong>{completedOrder.order_number}</strong></div>
                                <div>التاريخ: {formatDate(completedOrder.date || completedOrder.created_at)}</div>
                                <div>العميل: {completedOrder.contact?.name || 'عميل نقدي عام'}</div>
                                <div>الكاشير: جلسة #{openSession.session_number}</div>
                            </div>

                            <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '11px', margin: '8px 0' }}>
                                <thead>
                                    <tr style={{ borderBottom: '1px solid #000', textAlign: 'right' }}>
                                        <th style={{ padding: '4px 0' }}>الصنف</th>
                                        <th style={{ padding: '4px 0', textAlign: 'center' }}>الكمية</th>
                                        <th style={{ padding: '4px 0', textAlign: 'left' }}>الإجمالي</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {(completedOrder.lines || []).map((line, i) => (
                                        <React.Fragment key={i}>
                                            <tr>
                                                <td style={{ padding: '4px 0', fontWeight: 700 }}>
                                                    {line.product?.name}
                                                </td>
                                                <td style={{ padding: '4px 0', textAlign: 'center' }}>
                                                    {parseFloat(line.quantity)}
                                                </td>
                                                <td style={{ padding: '4px 0', textAlign: 'left', fontWeight: 700 }}>
                                                    {Number(line.total_amount).toFixed(2)}
                                                </td>
                                            </tr>
                                            {line.serials && line.serials.length > 0 && (
                                                <tr>
                                                    <td colSpan="3" style={{ fontSize: '9px', color: '#444', paddingBottom: '4px' }}>
                                                        S/N: {line.serials.map(s =>
                                                            s.product_serial?.serial_number ||
                                                            s.product_serial?.imei1 ||
                                                            s.serial_number ||
                                                            s.serial_id
                                                        ).filter(Boolean).join(', ')}
                                                    </td>
                                                </tr>
                                            )}
                                        </React.Fragment>
                                    ))}
                                </tbody>
                            </table>

                            <div style={{ borderTop: '1px dashed #000', paddingTop: '6px', fontSize: '11px' }}>
                                <div style={{ display: 'flex', justifyContent: 'space-between', margin: '2px 0' }}>
                                    <span>المجموع قبل الضريبة:</span>
                                    <span>{Number(completedOrder.subtotal).toFixed(2)} ر.س</span>
                                </div>
                                <div style={{ display: 'flex', justifyContent: 'space-between', margin: '2px 0' }}>
                                    <span>ضريبة القيمة المضافة:</span>
                                    <span>{Number(completedOrder.tax_amount).toFixed(2)} ر.س</span>
                                </div>
                                <div style={{ display: 'flex', justifyContent: 'space-between', margin: '4px 0', fontSize: '14px', fontWeight: 900 }}>
                                    <span>الإجمالي الكلي:</span>
                                    <span>{Number(completedOrder.total_amount).toFixed(2)} ر.س</span>
                                </div>
                                <div style={{ display: 'flex', justifyContent: 'space-between', margin: '2px 0' }}>
                                    <span>المدفوع:</span>
                                    <span>{Number(completedOrder.paid_amount).toFixed(2)} ر.س</span>
                                </div>
                            </div>

                            {business?.tax_number && completedZatcaQr && (
                                <div style={{ display: 'flex', justifyContent: 'center', marginTop: '12px', marginBottom: '8px' }}>
                                    <QRCodeSVG value={completedZatcaQr} size={110} level="M" />
                                </div>
                            )}

                            <div style={{ textAlign: 'center', marginTop: '14px', fontSize: '10px', color: '#555' }}>
                                <p style={{ margin: '2px 0' }}>شكراً لزيارتكم ونسعد بخدمتكم دائماً</p>
                                <p style={{ margin: '2px 0' }}>البضاعة المباعة ترد وتستبدل حسب الشروط</p>
                            </div>
                        </div>

                        <div style={{
                            padding: '12px 16px', borderTop: '1px solid #e2e8f0', background: '#f8fafc',
                            display: 'flex', gap: '8px', alignItems: 'center',
                        }}>
                            <button
                                type="button"
                                onClick={handlePrintReceipt}
                                style={{
                                    flex: 1, padding: '10px 16px', borderRadius: '8px', border: 'none',
                                    background: '#0f172a', color: '#fff', fontWeight: 700, fontSize: '14px',
                                    cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '6px',
                                }}
                            >
                                <Printer size={16} />
                                طباعة الإيصال
                            </button>

                            <a
                                href={`/sales/${completedOrder.id}/print`}
                                target="_blank"
                                rel="noreferrer"
                                style={{
                                    padding: '9px 12px', borderRadius: '8px', border: '1px solid #cbd5e1',
                                    background: '#fff', color: '#1e293b', fontWeight: 600, fontSize: '13px',
                                    textDecoration: 'none', display: 'flex', alignItems: 'center', gap: '4px',
                                }}
                                title="عرض وطباعة فاتورة A4 كاملة"
                            >
                                <FileText size={15} />
                                فاتورة A4
                            </a>

                            <button
                                type="button"
                                onClick={() => setIsReceiptModalOpen(false)}
                                style={{
                                    padding: '10px 16px', borderRadius: '8px', border: '1px solid #cbd5e1',
                                    background: '#fff', color: '#475569', fontWeight: 600, fontSize: '14px',
                                    cursor: 'pointer',
                                }}
                            >
                                إغلاق
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ============================================================= */}
            {/* MODAL 4: Close POS Session Modal                              */}
            {/* ============================================================= */}
            {isCloseSessionModalOpen && (
                <div style={{
                    position: 'fixed', inset: 0, background: 'rgba(15, 23, 42, 0.65)',
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                    zIndex: 50, backdropFilter: 'blur(4px)',
                }}>
                    <div style={{
                        background: '#fff', borderRadius: '18px', width: '90%', maxWidth: '480px',
                        padding: '24px', boxShadow: '0 25px 50px rgba(0,0,0,0.25)',
                    }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                <PowerOff size={22} color="#ef4444" />
                                <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 700, color: '#0f172a' }}>
                                    إغلاق جلسة الكاشير {openSession.session_number}
                                </h3>
                            </div>
                            <button
                                type="button"
                                onClick={() => setIsCloseSessionModalOpen(false)}
                                style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: '#64748b' }}
                            >
                                <X size={20} />
                            </button>
                        </div>

                        {closeError && (
                            <div style={{
                                padding: '10px 14px', borderRadius: '8px', background: '#fef2f2',
                                border: '1px solid #fecaca', color: '#dc2626', fontSize: '13px',
                                fontWeight: 600, marginBottom: '14px',
                            }}>
                                {closeError}
                            </div>
                        )}

                        <form onSubmit={handleCloseSession}>
                            <div style={{
                                background: '#f8fafc', borderRadius: '12px', padding: '14px',
                                border: '1px solid #e2e8f0', marginBottom: '16px',
                                display: 'flex', flexDirection: 'column', gap: '8px', fontSize: '14px',
                            }}>
                                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                                    <span style={{ color: '#64748b' }}>الرصيد الافتتاحي:</span>
                                    <span style={{ fontWeight: 600 }}>{Number(openSession.opening_balance).toFixed(2)} ر.س</span>
                                </div>
                                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                                    <span style={{ color: '#64748b' }}>الرصيد الدفتري المتوقع:</span>
                                    <span style={{ fontWeight: 700, color: '#4f46e5' }}>
                                        {Number(openSession.expected_closing || openSession.opening_balance).toFixed(2)} ر.س
                                    </span>
                                </div>
                            </div>

                            <div style={{ marginBottom: '16px' }}>
                                <label style={{ display: 'block', fontSize: '14px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>
                                    الرصيد الفعلي في الدرج (العد الحقيقي) <span style={{ color: '#ef4444' }}>*</span>
                                </label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    required
                                    value={actualClosingBalance}
                                    onChange={e => setActualClosingBalance(e.target.value)}
                                    placeholder="0.00"
                                    style={{
                                        width: '100%', padding: '10px 12px', borderRadius: '8px',
                                        border: '1px solid #cbd5e1', fontSize: '16px', fontWeight: 700,
                                        boxSizing: 'border-box',
                                    }}
                                />
                            </div>

                            <div style={{ marginBottom: '20px' }}>
                                <label style={{ display: 'block', fontSize: '14px', fontWeight: 600, color: '#334155', marginBottom: '6px' }}>
                                    ملاحظات الإغلاق
                                </label>
                                <textarea
                                    rows="2"
                                    value={closingNotes}
                                    onChange={e => setClosingNotes(e.target.value)}
                                    style={{
                                        width: '100%', padding: '10px 12px', borderRadius: '8px',
                                        border: '1px solid #cbd5e1', fontSize: '13px',
                                        boxSizing: 'border-box',
                                    }}
                                    placeholder="أي ملاحظات حول الجلسة أو الفروقات..."
                                />
                            </div>

                            <div style={{ display: 'flex', gap: '10px' }}>
                                <button
                                    type="button"
                                    onClick={() => setIsCloseSessionModalOpen(false)}
                                    style={{
                                        padding: '10px 18px', borderRadius: '8px', border: '1px solid #cbd5e1',
                                        background: '#fff', color: '#475569', fontWeight: 600, fontSize: '14px',
                                        cursor: 'pointer',
                                    }}
                                >
                                    إلغاء
                                </button>
                                <button
                                    type="submit"
                                    disabled={isClosingSession || !actualClosingBalance}
                                    style={{
                                        flex: 1, padding: '10px 18px', borderRadius: '8px', border: 'none',
                                        background: '#ef4444', color: '#fff', fontWeight: 700, fontSize: '14px',
                                        cursor: isClosingSession || !actualClosingBalance ? 'not-allowed' : 'pointer',
                                    }}
                                >
                                    {isClosingSession ? 'جاري الإغلاق...' : 'تأكيد إغلاق الجلسة'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* ============================================================= */}
            {/* MODAL 5: Register Details (Screen 1 تفاصيل الوردية)           */}
            {/* ============================================================= */}
            <RegisterDetailsModal
                isOpen={isShiftSummaryModalOpen}
                onClose={() => setIsShiftSummaryModalOpen(false)}
                session={openSession}
                shiftSummary={shiftSummary}
            />

            {/* ============================================================= */}
            {/* MODAL 6: Held Drafts Modal (الفواتير المعلقة)                  */}
            {/* ============================================================= */}
            <PosHeldDraftsModal
                isOpen={isHeldDraftsModalOpen}
                onClose={() => setIsHeldDraftsModalOpen(false)}
                heldDrafts={heldDraftsList}
                onRestore={handleRestoreHeldDraft}
                onDelete={handleDeleteHeldDraft}
            />

            {/* ============================================================= */}
            {/* MODAL 7: Recent Sales Modal (العمليات الأخيرة)                 */}
            {/* ============================================================= */}
            <PosRecentSalesModal
                isOpen={isRecentSalesModalOpen}
                onClose={() => setIsRecentSalesModalOpen(false)}
                sales={recentSalesList}
            />

            {/* ============================================================= */}
            {/* MODAL 8: Quick Customer Creation Modal                        */}
            {/* ============================================================= */}
            <ModalShell
                open={showQuickCustomerModal}
                isOpen={showQuickCustomerModal}
                onClose={() => setShowQuickCustomerModal(false)}
                title="إضافة عميل سريع"
                maxWidth="max-w-md"
            >
                <form onSubmit={handleQuickCustomerSubmit} className="space-y-4">
                    {quickCustomerError && (
                        <div className="p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg">
                            {quickCustomerError}
                        </div>
                    )}
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">
                            اسم العميل <span className="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            required
                            value={quickCustomerForm.name}
                            onChange={e => setQuickCustomerForm({ ...quickCustomerForm, name: e.target.value })}
                            className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-medium focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            placeholder="الاسم الكامل للعميل"
                        />
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">
                            رقم الجوال
                        </label>
                        <input
                            type="text"
                            value={quickCustomerForm.phone}
                            onChange={e => setQuickCustomerForm({ ...quickCustomerForm, phone: e.target.value })}
                            className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-medium focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            placeholder="05XXXXXXXX"
                            dir="ltr"
                        />
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">
                            الرقم الضريبي (اختياري)
                        </label>
                        <input
                            type="text"
                            value={quickCustomerForm.tax_number}
                            onChange={e => setQuickCustomerForm({ ...quickCustomerForm, tax_number: e.target.value })}
                            className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-medium focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            placeholder="3XXXXXXXXXXXXXX"
                            dir="ltr"
                        />
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">
                            سقف الائتمان (ر.س)
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            value={quickCustomerForm.credit_limit}
                            onChange={e => setQuickCustomerForm({ ...quickCustomerForm, credit_limit: e.target.value })}
                            className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-medium focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            placeholder="0.00"
                        />
                    </div>

                    <div className="flex justify-end gap-2 pt-2 border-t border-slate-200">
                        <button
                            type="button"
                            onClick={() => setShowQuickCustomerModal(false)}
                            className="px-4 py-2 border border-slate-300 rounded-lg text-xs font-bold text-slate-700 hover:bg-slate-50"
                        >
                            إلغاء
                        </button>
                        <button
                            type="submit"
                            disabled={quickCustomerSaving}
                            className="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold disabled:opacity-50"
                        >
                            {quickCustomerSaving ? 'جاري الحفظ...' : 'حفظ واختيار العميل'}
                        </button>
                    </div>
                </form>
            </ModalShell>

            {/* ============================================================= */}
            {/* MODAL 9: Customer Preview Modal (معاينة بيانات ورصيد العميل)  */}
            {/* ============================================================= */}
            <ModalShell
                open={showCustomerPreview && !!selectedCustomer}
                isOpen={showCustomerPreview && !!selectedCustomer}
                onClose={() => setShowCustomerPreview(false)}
                title="بطاقة العميل ومعلومات الحساب"
                maxWidth="max-w-md"
            >
                {selectedCustomer && (
                    <div className="space-y-3 text-sm">
                        <div className="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-2">
                            <div className="flex justify-between">
                                <span className="text-slate-500 text-xs">اسم العميل:</span>
                                <span className="font-bold text-slate-900">{selectedCustomer.name}</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-slate-500 text-xs">رقم الجوال:</span>
                                <span className="font-mono text-slate-800" dir="ltr">{selectedCustomer.phone || 'غير مسجل'}</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-slate-500 text-xs">الرقم الضريبي:</span>
                                <span className="font-mono text-slate-800" dir="ltr">{selectedCustomer.tax_number || 'غير مسجل'}</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-slate-500 text-xs">سقف الائتمان المسموح:</span>
                                <span className="font-bold text-blue-600">{formatCurrency(selectedCustomer.credit_limit || 0)}</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-slate-500 text-xs">الرصيد الحالي:</span>
                                <span className={`font-bold ${(selectedCustomer.balance || 0) > 0 ? 'text-red-600' : 'text-emerald-600'}`}>
                                    {formatCurrency(selectedCustomer.balance || 0)}
                                </span>
                            </div>
                        </div>

                        <div className="flex justify-end pt-2">
                            <button
                                type="button"
                                onClick={() => setShowCustomerPreview(false)}
                                className="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold"
                            >
                                إغلاق
                            </button>
                        </div>
                    </div>
                )}
            </ModalShell>

            {/* ============================================================= */}
            {/* MODAL 10: Simple Calculator Modal                             */}
            {/* ============================================================= */}
            <ModalShell
                open={isCalculatorOpen}
                isOpen={isCalculatorOpen}
                onClose={() => setIsCalculatorOpen(false)}
                title="آلة حاسبة سريعة للكاشير"
                maxWidth="max-w-xs"
            >
                <div className="p-2 space-y-3">
                    <div className="bg-slate-900 text-white p-3 rounded-xl text-left font-mono text-2xl font-bold tracking-wider overflow-x-auto" dir="ltr">
                        {calcDisplay}
                    </div>

                    <div className="grid grid-cols-4 gap-2 text-sm font-bold">
                        <button type="button" onClick={handleCalcClear} className="col-span-2 p-2.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200">C</button>
                        <button type="button" onClick={() => handleCalcOp('/')} className="p-2.5 bg-slate-200 text-slate-800 rounded-lg hover:bg-slate-300">÷</button>
                        <button type="button" onClick={() => handleCalcOp('*')} className="p-2.5 bg-slate-200 text-slate-800 rounded-lg hover:bg-slate-300">×</button>

                        <button type="button" onClick={() => handleCalcDigit(7)} className="p-2.5 bg-white border border-slate-200 rounded-lg hover:bg-slate-50">7</button>
                        <button type="button" onClick={() => handleCalcDigit(8)} className="p-2.5 bg-white border border-slate-200 rounded-lg hover:bg-slate-50">8</button>
                        <button type="button" onClick={() => handleCalcDigit(9)} className="p-2.5 bg-white border border-slate-200 rounded-lg hover:bg-slate-50">9</button>
                        <button type="button" onClick={() => handleCalcOp('-')} className="p-2.5 bg-slate-200 text-slate-800 rounded-lg hover:bg-slate-300">-</button>

                        <button type="button" onClick={() => handleCalcDigit(4)} className="p-2.5 bg-white border border-slate-200 rounded-lg hover:bg-slate-50">4</button>
                        <button type="button" onClick={() => handleCalcDigit(5)} className="p-2.5 bg-white border border-slate-200 rounded-lg hover:bg-slate-50">5</button>
                        <button type="button" onClick={() => handleCalcDigit(6)} className="p-2.5 bg-white border border-slate-200 rounded-lg hover:bg-slate-50">6</button>
                        <button type="button" onClick={() => handleCalcOp('+')} className="p-2.5 bg-slate-200 text-slate-800 rounded-lg hover:bg-slate-300">+</button>

                        <button type="button" onClick={() => handleCalcDigit(1)} className="p-2.5 bg-white border border-slate-200 rounded-lg hover:bg-slate-50">1</button>
                        <button type="button" onClick={() => handleCalcDigit(2)} className="p-2.5 bg-white border border-slate-200 rounded-lg hover:bg-slate-50">2</button>
                        <button type="button" onClick={() => handleCalcDigit(3)} className="p-2.5 bg-white border border-slate-200 rounded-lg hover:bg-slate-50">3</button>
                        <button type="button" onClick={handleCalcEqual} className="row-span-2 p-2.5 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 flex items-center justify-center text-lg">=</button>

                        <button type="button" onClick={() => handleCalcDigit(0)} className="col-span-2 p-2.5 bg-white border border-slate-200 rounded-lg hover:bg-slate-50">0</button>
                        <button type="button" onClick={() => handleCalcDigit('.')} className="p-2.5 bg-white border border-slate-200 rounded-lg hover:bg-slate-50">.</button>
                    </div>
                </div>
            </ModalShell>

            <ModalShell
                open={Boolean(variationSelectorProduct)}
                onClose={() => setVariationSelectorProduct(null)}
                title={variationSelectorProduct ? `اختر النسخة: ${variationSelectorProduct.name}` : 'اختر النسخة'}
                maxWidth="max-w-lg"
            >
                {variationSelectorProduct && (
                    <div className="space-y-3">
                        {(!variationSelectorProduct.variations || variationSelectorProduct.variations.length === 0) ? (
                            <p className="text-sm text-slate-600 text-center py-6">
                                لا توجد نسخ متاحة لهذا المنتج المتغير.
                            </p>
                        ) : (
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                {variationSelectorProduct.variations.map((variation) => {
                                    const stock = Number(variation.stock_balance) || 0;
                                    const outOfStock = stock <= 0;
                                    const price = Number(variation.selling_price ?? variationSelectorProduct.selling_price) || 0;
                                    return (
                                        <button
                                            key={variation.id}
                                            type="button"
                                            disabled={outOfStock}
                                            onClick={() => {
                                                const prod = variationSelectorProduct;
                                                setVariationSelectorProduct(null);
                                                addToCart(prod, null, variation);
                                            }}
                                            className={`text-right p-3 rounded-xl border transition ${
                                                outOfStock
                                                    ? 'bg-slate-50 border-slate-200 text-slate-400 cursor-not-allowed opacity-50 pointer-events-none'
                                                    : 'bg-white border-slate-200 hover:border-indigo-500 hover:bg-indigo-50/40 cursor-pointer'
                                            }`}
                                        >
                                            <div className="font-bold text-sm text-slate-900">{variation.name}</div>
                                            {variation.sku && (
                                                <div className="text-xs text-slate-500 mt-0.5">SKU: {variation.sku}</div>
                                            )}
                                            <div className="flex items-center justify-between mt-2 text-xs font-bold">
                                                <span className="text-indigo-700">{price.toFixed(2)} ر.س</span>
                                                <span className={outOfStock ? 'text-rose-600' : 'text-emerald-700'}>
                                                    {outOfStock ? 'نفد المخزون' : `المتاح: ${stock}`}
                                                </span>
                                            </div>
                                        </button>
                                    );
                                })}
                            </div>
                        )}
                    </div>
                )}
            </ModalShell>
        </div>
    );
}
