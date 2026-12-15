import React, { useState, useEffect } from 'react';
import { useLanguage } from '../../Contexts/LanguageContext';
import { adminService } from '../../Services/api';
import {
  ShoppingBag,
  Plus,
  Edit2,
  Power,
  Link2,
  Loader2,
  AlertCircle,
  X,
  CheckCircle2,
  Smartphone,
} from 'lucide-react';

interface IapStoreProduct {
  id: number;
  iap_product_id: number;
  store: 'google_play' | 'app_store';
  app_id: string;
  product_id: string;
  subscription_group_id?: string | null;
  base_plan_id?: string | null;
  offer_id?: string | null;
  is_active: boolean;
}

interface IapProduct {
  id: number;
  code: string;
  name: string;
  name_ar?: string | null;
  description?: string | null;
  description_ar?: string | null;
  product_type: 'consumable' | 'non_consumable' | 'subscription' | 'non_renewing_subscription';
  entitlement_code?: string | null;
  balance_code?: string | null;
  consumable_quantity?: number | null;
  duration_days?: number | null;
  is_active: boolean;
  sort_order: number;
  store_products?: IapStoreProduct[];
  storeProducts?: IapStoreProduct[];
}

const DEFAULT_APP_IDS: Record<'google_play' | 'app_store', string> = {
  google_play: 'com.ewan_mobile_app',
  app_store: 'com.ewangeniuses.ewanapp',
};

const PRODUCT_TYPES = [
  { value: 'consumable', labelAr: 'قابل للاستهلاك (عملات)', labelEn: 'Consumable' },
  { value: 'non_consumable', labelAr: 'غير قابل للاستهلاك', labelEn: 'Non-Consumable' },
  { value: 'subscription', labelAr: 'اشتراك متجدد', labelEn: 'Subscription' },
  { value: 'non_renewing_subscription', labelAr: 'اشتراك غير متجدد', labelEn: 'Non-Renewing Subscription' },
] as const;

export const IapProductsTab: React.FC = () => {
  const { language } = useLanguage();
  const isAr = language === 'ar';

  const [products, setProducts] = useState<IapProduct[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState('');
  const [successMsg, setSuccessMsg] = useState('');

  const [showProductModal, setShowProductModal] = useState(false);
  const [editingProduct, setEditingProduct] = useState<IapProduct | null>(null);
  const [isSavingProduct, setIsSavingProduct] = useState(false);
  const [productForm, setProductForm] = useState({
    code: '',
    name: '',
    name_ar: '',
    description: '',
    description_ar: '',
    product_type: 'consumable' as IapProduct['product_type'],
    entitlement_code: '',
    balance_code: 'coins',
    consumable_quantity: '',
    duration_days: '',
    sort_order: '0',
    is_active: true,
  });

  const [mappingProduct, setMappingProduct] = useState<IapProduct | null>(null);
  const [isSavingMapping, setIsSavingMapping] = useState(false);
  const [mappingForm, setMappingForm] = useState({
    store: 'google_play' as 'google_play' | 'app_store',
    app_id: DEFAULT_APP_IDS.google_play,
    product_id: '',
    subscription_group_id: '',
    base_plan_id: '',
    offer_id: '',
    is_active: true,
  });

  useEffect(() => {
    fetchProducts();
  }, []);

  const fetchProducts = async () => {
    try {
      setIsLoading(true);
      setError('');
      const data = await adminService.getIapProducts();
      setProducts(Array.isArray(data) ? data : []);
    } catch (err: any) {
      setError(err.message || (isAr ? 'حدث خطأ أثناء جلب المنتجات' : 'Failed to fetch products'));
    } finally {
      setIsLoading(false);
    }
  };

  const getStoreMappings = (product: IapProduct): IapStoreProduct[] => {
    return product.store_products || product.storeProducts || [];
  };

  const openCreateModal = () => {
    setEditingProduct(null);
    setProductForm({
      code: '',
      name: '',
      name_ar: '',
      description: '',
      description_ar: '',
      product_type: 'consumable',
      entitlement_code: '',
      balance_code: 'coins',
      consumable_quantity: '',
      duration_days: '',
      sort_order: String(products.length + 1),
      is_active: true,
    });
    setShowProductModal(true);
  };

  const openEditModal = (product: IapProduct) => {
    setEditingProduct(product);
    setProductForm({
      code: product.code,
      name: product.name,
      name_ar: product.name_ar || '',
      description: product.description || '',
      description_ar: product.description_ar || '',
      product_type: product.product_type,
      entitlement_code: product.entitlement_code || '',
      balance_code: product.balance_code || '',
      consumable_quantity: product.consumable_quantity != null ? String(product.consumable_quantity) : '',
      duration_days: product.duration_days != null ? String(product.duration_days) : '',
      sort_order: String(product.sort_order ?? 0),
      is_active: product.is_active,
    });
    setShowProductModal(true);
  };

  const handleSaveProduct = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      setIsSavingProduct(true);
      setError('');

      const payload: Record<string, any> = {
        name: productForm.name.trim(),
        name_ar: productForm.name_ar.trim() || null,
        description: productForm.description.trim() || null,
        description_ar: productForm.description_ar.trim() || null,
        entitlement_code: productForm.entitlement_code.trim() || null,
        balance_code: productForm.balance_code.trim() || null,
        consumable_quantity: productForm.consumable_quantity ? Number(productForm.consumable_quantity) : null,
        duration_days: productForm.duration_days ? Number(productForm.duration_days) : null,
        sort_order: Number(productForm.sort_order || 0),
        is_active: productForm.is_active,
      };

      if (editingProduct) {
        await adminService.updateIapProduct(editingProduct.id, payload);
        setSuccessMsg(isAr ? 'تم تحديث المنتج بنجاح' : 'Product updated successfully');
      } else {
        payload.code = productForm.code.trim();
        payload.product_type = productForm.product_type;
        await adminService.createIapProduct(payload);
        setSuccessMsg(isAr ? 'تم إضافة المنتج بنجاح' : 'Product created successfully');
      }

      setShowProductModal(false);
      await fetchProducts();
    } catch (err: any) {
      setError(err.message || (isAr ? 'فشل حفظ المنتج' : 'Failed to save product'));
    } finally {
      setIsSavingProduct(false);
    }
  };

  const handleToggleProduct = async (id: number) => {
    try {
      setError('');
      await adminService.toggleIapProduct(id);
      await fetchProducts();
    } catch (err: any) {
      setError(err.message || (isAr ? 'فشل تغيير حالة المنتج' : 'Failed to toggle product'));
    }
  };

  const openMappingModal = (product: IapProduct, initialStore: 'google_play' | 'app_store' = 'google_play') => {
    setMappingProduct(product);
    const existing = getStoreMappings(product).find(m => m.store === initialStore);
    setMappingForm({
      store: initialStore,
      app_id: existing?.app_id || DEFAULT_APP_IDS[initialStore],
      product_id: existing?.product_id || product.code,
      subscription_group_id: existing?.subscription_group_id || '',
      base_plan_id: existing?.base_plan_id || '',
      offer_id: existing?.offer_id || '',
      is_active: existing ? existing.is_active : true,
    });
  };

  const handleStoreChange = (store: 'google_play' | 'app_store') => {
    if (!mappingProduct) return;
    const existing = getStoreMappings(mappingProduct).find(m => m.store === store);
    setMappingForm({
      store,
      app_id: existing?.app_id || DEFAULT_APP_IDS[store],
      product_id: existing?.product_id || mappingProduct.code,
      subscription_group_id: existing?.subscription_group_id || '',
      base_plan_id: existing?.base_plan_id || '',
      offer_id: existing?.offer_id || '',
      is_active: existing ? existing.is_active : true,
    });
  };

  const handleSaveMapping = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!mappingProduct) return;
    try {
      setIsSavingMapping(true);
      setError('');
      await adminService.upsertIapStoreMapping(mappingProduct.id, {
        store: mappingForm.store,
        app_id: mappingForm.app_id.trim(),
        product_id: mappingForm.product_id.trim(),
        subscription_group_id: mappingForm.subscription_group_id.trim() || null,
        base_plan_id: mappingForm.base_plan_id.trim() || null,
        offer_id: mappingForm.offer_id.trim() || null,
        is_active: mappingForm.is_active,
      });
      setSuccessMsg(isAr ? 'تم حفظ ربط المتجر بنجاح' : 'Store mapping saved successfully');
      setMappingProduct(null);
      await fetchProducts();
    } catch (err: any) {
      setError(err.message || (isAr ? 'فشل حفظ ربط المتجر' : 'Failed to save store mapping'));
    } finally {
      setIsSavingMapping(false);
    }
  };

  const getTypeLabel = (type: string) => {
    const found = PRODUCT_TYPES.find(t => t.value === type);
    return found ? (isAr ? found.labelAr : found.labelEn) : type;
  };

  if (isLoading) {
    return (
      <div className="flex items-center justify-center p-12">
        <Loader2 className="w-8 h-8 text-primary animate-spin" />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div className="bg-white rounded-xl shadow-[var(--shadow-sm)] border border-[var(--border)] overflow-hidden">
        <div className="p-6 border-b border-[var(--border)] flex flex-wrap items-center justify-between gap-4">
          <div>
            <h2 className="text-lg font-bold text-navy flex items-center gap-2">
              <ShoppingBag className="w-5 h-5 text-primary" />
              {isAr ? 'إدارة منتجات الشراء داخل التطبيق (IAP)' : 'In-App Purchase Products (IAP)'}
            </h2>
            <p className="text-sm text-slate-500 mt-1">
              {isAr
                ? 'إضافة وتعديل المنتجات وربطها بمعرفات متجر Google Play و App Store'
                : 'Manage products and their Google Play / App Store mappings'}
            </p>
          </div>
          <button
            onClick={openCreateModal}
            className="flex items-center gap-2 px-4 py-2.5 bg-primary text-white rounded-xl hover:bg-primary/90 transition-colors text-sm font-medium"
          >
            <Plus className="w-4 h-4" />
            {isAr ? 'إضافة منتج جديد' : 'Add Product'}
          </button>
        </div>

        <div className="p-6 space-y-4">
          {error && (
            <div className="p-4 bg-red-50 text-red-600 rounded-lg flex items-center gap-2 text-sm">
              <AlertCircle className="w-5 h-5 flex-shrink-0" />
              <span>{error}</span>
            </div>
          )}

          {successMsg && (
            <div className="p-4 bg-green-50 text-green-700 rounded-lg flex items-center justify-between text-sm">
              <div className="flex items-center gap-2">
                <CheckCircle2 className="w-5 h-5 flex-shrink-0" />
                <span>{successMsg}</span>
              </div>
              <button onClick={() => setSuccessMsg('')} className="text-green-700 hover:text-green-900">
                <X className="w-4 h-4" />
              </button>
            </div>
          )}

          {products.length === 0 ? (
            <div className="p-8 text-center text-slate-500 bg-[var(--light-bg)] rounded-xl border border-[var(--border)]">
              {isAr ? 'لا توجد منتجات مضافة حالياً.' : 'No IAP products found.'}
            </div>
          ) : (
            <div className="space-y-4">
              {products.map((product) => {
                const mappings = getStoreMappings(product);
                return (
                  <div
                    key={product.id}
                    className="p-5 bg-[var(--light-bg)] rounded-xl border border-[var(--border)] flex flex-col gap-4"
                  >
                    <div className="flex flex-wrap items-start justify-between gap-4">
                      <div className="space-y-1">
                        <div className="flex flex-wrap items-center gap-2">
                          <h3 className="font-bold text-navy text-base">
                            {isAr ? (product.name_ar || product.name) : product.name}
                          </h3>
                          <span className="px-2.5 py-0.5 rounded-full text-xs font-mono bg-slate-200 text-slate-700">
                            {product.code}
                          </span>
                          <span className="px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                            {getTypeLabel(product.product_type)}
                          </span>
                          <span
                            className={`px-2.5 py-0.5 rounded-full text-xs font-medium ${
                              product.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
                            }`}
                          >
                            {product.is_active ? (isAr ? 'مفعل' : 'Active') : (isAr ? 'معطل' : 'Inactive')}
                          </span>
                        </div>
                        <p className="text-xs text-slate-500">
                          {product.name}
                          {product.consumable_quantity ? ` • ${product.consumable_quantity} ${product.balance_code || ''}` : ''}
                          {product.entitlement_code ? ` • ${product.entitlement_code}` : ''}
                          {product.duration_days ? ` • ${product.duration_days} ${isAr ? 'يوم' : 'days'}` : ''}
                        </p>
                      </div>

                      <div className="flex flex-wrap items-center gap-2">
                        <button
                          onClick={() => openMappingModal(product)}
                          className="px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition-colors text-xs font-medium flex items-center gap-1.5"
                        >
                          <Link2 className="w-4 h-4" />
                          {isAr ? 'ربط المتاجر' : 'Store Mappings'}
                        </button>
                        <button
                          onClick={() => openEditModal(product)}
                          className="px-3 py-1.5 rounded-lg bg-slate-200/70 text-navy hover:bg-slate-200 transition-colors text-xs font-medium flex items-center gap-1.5"
                        >
                          <Edit2 className="w-4 h-4" />
                          {isAr ? 'تعديل' : 'Edit'}
                        </button>
                        <button
                          onClick={() => handleToggleProduct(product.id)}
                          className={`px-3 py-1.5 rounded-lg transition-colors text-xs font-medium flex items-center gap-1.5 ${
                            product.is_active
                              ? 'bg-red-50 text-red-600 hover:bg-red-100'
                              : 'bg-green-50 text-green-600 hover:bg-green-100'
                          }`}
                        >
                          <Power className="w-4 h-4" />
                          {product.is_active ? (isAr ? 'تعطيل' : 'Disable') : (isAr ? 'تفعيل' : 'Enable')}
                        </button>
                      </div>
                    </div>

                    <div className="border-t border-[var(--border)] pt-3">
                      <div className="text-xs font-semibold text-slate-600 mb-2 flex items-center gap-1.5">
                        <Smartphone className="w-3.5 h-3.5" />
                        {isAr ? 'ربط المتاجر:' : 'Store Mappings:'}
                      </div>
                      {mappings.length === 0 ? (
                        <p className="text-xs text-amber-700 bg-amber-50 px-3 py-2 rounded-lg border border-amber-200">
                          {isAr
                            ? 'لم يتم ربط هذا المنتج بأي متجر بعد.'
                            : 'No store mappings configured for this product yet.'}
                        </p>
                      ) : (
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-2">
                          {mappings.map((m) => (
                            <div
                              key={m.id}
                              className="bg-white p-3 rounded-lg border border-[var(--border)] flex items-center justify-between text-xs"
                            >
                              <div className="space-y-0.5">
                                <div className="font-semibold text-navy flex items-center gap-2">
                                  <span>{m.store === 'google_play' ? 'Google Play' : 'App Store'}</span>
                                  <span
                                    className={`px-2 py-0.5 rounded-full text-[11px] ${
                                      m.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
                                    }`}
                                  >
                                    {m.is_active ? (isAr ? 'مفعل' : 'Active') : (isAr ? 'معطل' : 'Inactive')}
                                  </span>
                                </div>
                                <div className="text-slate-500 font-mono">
                                  {m.product_id} ({m.app_id})
                                </div>
                                {(m.base_plan_id || m.offer_id) && (
                                  <div className="text-slate-400 font-mono">
                                    {m.base_plan_id ? `base_plan: ${m.base_plan_id}` : ''}
                                    {m.offer_id ? ` • offer: ${m.offer_id}` : ''}
                                  </div>
                                )}
                              </div>
                              <button
                                onClick={() => openMappingModal(product, m.store)}
                                className="text-primary hover:underline font-medium"
                              >
                                {isAr ? 'تعديل' : 'Edit'}
                              </button>
                            </div>
                          ))}
                        </div>
                      )}
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </div>
      </div>

      {showProductModal && (
        <div className="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl max-w-xl w-full max-h-[90vh] overflow-y-auto shadow-xl">
            <div className="p-5 border-b border-[var(--border)] flex items-center justify-between">
              <h3 className="font-bold text-navy text-lg">
                {editingProduct
                  ? (isAr ? 'تعديل المنتج' : 'Edit Product')
                  : (isAr ? 'إضافة منتج IAP جديد' : 'Add New IAP Product')}
              </h3>
              <button onClick={() => setShowProductModal(false)} className="text-slate-400 hover:text-navy">
                <X className="w-5 h-5" />
              </button>
            </div>
            <form onSubmit={handleSaveProduct} className="p-5 space-y-4">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'الكود (code) *' : 'Code *'}
                  </label>
                  <input
                    type="text"
                    required
                    disabled={!!editingProduct}
                    value={productForm.code}
                    onChange={(e) => setProductForm({ ...productForm, code: e.target.value })}
                    placeholder="coins_500"
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm disabled:bg-slate-100"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'نوع المنتج *' : 'Product Type *'}
                  </label>
                  <select
                    disabled={!!editingProduct}
                    value={productForm.product_type}
                    onChange={(e) =>
                      setProductForm({ ...productForm, product_type: e.target.value as IapProduct['product_type'] })
                    }
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm disabled:bg-slate-100"
                  >
                    {PRODUCT_TYPES.map((pt) => (
                      <option key={pt.value} value={pt.value}>
                        {isAr ? pt.labelAr : pt.labelEn}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'الاسم (إنجليزي) *' : 'Name (EN) *'}
                  </label>
                  <input
                    type="text"
                    required
                    value={productForm.name}
                    onChange={(e) => setProductForm({ ...productForm, name: e.target.value })}
                    placeholder="500 Coins"
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'الاسم (عربي)' : 'Name (AR)'}
                  </label>
                  <input
                    type="text"
                    value={productForm.name_ar}
                    onChange={(e) => setProductForm({ ...productForm, name_ar: e.target.value })}
                    placeholder="500 عملة"
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'الوصف (إنجليزي)' : 'Description (EN)'}
                  </label>
                  <textarea
                    rows={2}
                    value={productForm.description}
                    onChange={(e) => setProductForm({ ...productForm, description: e.target.value })}
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'الوصف (عربي)' : 'Description (AR)'}
                  </label>
                  <textarea
                    rows={2}
                    value={productForm.description_ar}
                    onChange={(e) => setProductForm({ ...productForm, description_ar: e.target.value })}
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'كود الرصيد (balance_code)' : 'Balance Code'}
                  </label>
                  <input
                    type="text"
                    value={productForm.balance_code}
                    onChange={(e) => setProductForm({ ...productForm, balance_code: e.target.value })}
                    placeholder="coins"
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'الكمية (consumable_quantity)' : 'Consumable Quantity'}
                  </label>
                  <input
                    type="number"
                    min={1}
                    value={productForm.consumable_quantity}
                    onChange={(e) => setProductForm({ ...productForm, consumable_quantity: e.target.value })}
                    placeholder="500"
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'كود الصلاحية (entitlement_code)' : 'Entitlement Code'}
                  </label>
                  <input
                    type="text"
                    value={productForm.entitlement_code}
                    onChange={(e) => setProductForm({ ...productForm, entitlement_code: e.target.value })}
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'المدة بالأيام (duration_days)' : 'Duration (Days)'}
                  </label>
                  <input
                    type="number"
                    min={1}
                    value={productForm.duration_days}
                    onChange={(e) => setProductForm({ ...productForm, duration_days: e.target.value })}
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'الترتيب (sort_order)' : 'Sort Order'}
                  </label>
                  <input
                    type="number"
                    value={productForm.sort_order}
                    onChange={(e) => setProductForm({ ...productForm, sort_order: e.target.value })}
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm"
                  />
                </div>
              </div>

              <label className="flex items-center gap-2 text-sm text-navy cursor-pointer">
                <input
                  type="checkbox"
                  checked={productForm.is_active}
                  onChange={(e) => setProductForm({ ...productForm, is_active: e.target.checked })}
                  className="rounded border-slate-300"
                />
                <span>{isAr ? 'المنتج مفعل' : 'Product Active'}</span>
              </label>

              <div className="flex justify-end gap-2 pt-3 border-t border-[var(--border)]">
                <button
                  type="button"
                  onClick={() => setShowProductModal(false)}
                  className="px-4 py-2 rounded-lg border border-[var(--border)] text-sm text-slate-600 hover:bg-slate-50"
                >
                  {isAr ? 'إلغاء' : 'Cancel'}
                </button>
                <button
                  type="submit"
                  disabled={isSavingProduct}
                  className="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:bg-primary/90 disabled:opacity-50 flex items-center gap-2"
                >
                  {isSavingProduct && <Loader2 className="w-4 h-4 animate-spin" />}
                  {isAr ? 'حفظ' : 'Save'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {mappingProduct && (
        <div className="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-xl">
            <div className="p-5 border-b border-[var(--border)] flex items-center justify-between">
              <h3 className="font-bold text-navy text-lg">
                {isAr ? `ربط المتجر: ${mappingProduct.name_ar || mappingProduct.name}` : `Store Mapping: ${mappingProduct.name}`}
              </h3>
              <button onClick={() => setMappingProduct(null)} className="text-slate-400 hover:text-navy">
                <X className="w-5 h-5" />
              </button>
            </div>
            <form onSubmit={handleSaveMapping} className="p-5 space-y-4">
              <div>
                <label className="block text-xs font-medium text-slate-700 mb-1">
                  {isAr ? 'المتجر *' : 'Store *'}
                </label>
                <select
                  value={mappingForm.store}
                  onChange={(e) => handleStoreChange(e.target.value as 'google_play' | 'app_store')}
                  className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm"
                >
                  <option value="google_play">Google Play (google_play)</option>
                  <option value="app_store">App Store (app_store)</option>
                </select>
              </div>

              <div>
                <label className="block text-xs font-medium text-slate-700 mb-1">
                  {isAr ? 'معرّف التطبيق (app_id) *' : 'App ID / Package Name *'}
                </label>
                <input
                  type="text"
                  required
                  value={mappingForm.app_id}
                  onChange={(e) => setMappingForm({ ...mappingForm, app_id: e.target.value })}
                  className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm font-mono"
                />
              </div>

              <div>
                <label className="block text-xs font-medium text-slate-700 mb-1">
                  {isAr ? 'معرّف المنتج في المتجر (product_id) *' : 'Store Product ID *'}
                </label>
                <input
                  type="text"
                  required
                  value={mappingForm.product_id}
                  onChange={(e) => setMappingForm({ ...mappingForm, product_id: e.target.value })}
                  placeholder="coins_500"
                  className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm font-mono"
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'Base Plan ID (للاشتراكات)' : 'Base Plan ID'}
                  </label>
                  <input
                    type="text"
                    value={mappingForm.base_plan_id}
                    onChange={(e) => setMappingForm({ ...mappingForm, base_plan_id: e.target.value })}
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm font-mono"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {isAr ? 'Offer ID (للاشتراكات)' : 'Offer ID'}
                  </label>
                  <input
                    type="text"
                    value={mappingForm.offer_id}
                    onChange={(e) => setMappingForm({ ...mappingForm, offer_id: e.target.value })}
                    className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm font-mono"
                  />
                </div>
              </div>

              <div>
                <label className="block text-xs font-medium text-slate-700 mb-1">
                  {isAr ? 'Subscription Group ID (لـ App Store)' : 'Subscription Group ID'}
                </label>
                <input
                  type="text"
                  value={mappingForm.subscription_group_id}
                  onChange={(e) => setMappingForm({ ...mappingForm, subscription_group_id: e.target.value })}
                  className="w-full px-3 py-2 border border-[var(--border)] rounded-lg text-sm font-mono"
                />
              </div>

              <label className="flex items-center gap-2 text-sm text-navy cursor-pointer">
                <input
                  type="checkbox"
                  checked={mappingForm.is_active}
                  onChange={(e) => setMappingForm({ ...mappingForm, is_active: e.target.checked })}
                  className="rounded border-slate-300"
                />
                <span>{isAr ? 'الربط مفعل' : 'Mapping Active'}</span>
              </label>

              <div className="flex justify-end gap-2 pt-3 border-t border-[var(--border)]">
                <button
                  type="button"
                  onClick={() => setMappingProduct(null)}
                  className="px-4 py-2 rounded-lg border border-[var(--border)] text-sm text-slate-600 hover:bg-slate-50"
                >
                  {isAr ? 'إلغاء' : 'Cancel'}
                </button>
                <button
                  type="submit"
                  disabled={isSavingMapping}
                  className="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:bg-primary/90 disabled:opacity-50 flex items-center gap-2"
                >
                  {isSavingMapping && <Loader2 className="w-4 h-4 animate-spin" />}
                  {isAr ? 'حفظ الربط' : 'Save Mapping'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};
