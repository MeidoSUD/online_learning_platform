
// =====================================================
// !! API SERVICE - PROD READY V44 !!
// =====================================================


const PRODUCTION_URL = `${window.location.origin}/api`;

const URL_STORAGE_KEY = 'api_base_url';

export let API_BASE_URL = localStorage.getItem(URL_STORAGE_KEY) || PRODUCTION_URL;

export const setApiUrl = (url: string) => {
  const cleanUrl = url.endsWith('/') ? url.slice(0, -1) : url;
  localStorage.setItem(URL_STORAGE_KEY, cleanUrl);
  API_BASE_URL = cleanUrl;
  window.location.reload();
};

export const resetApiUrl = () => {
  localStorage.removeItem(URL_STORAGE_KEY);
  API_BASE_URL = PRODUCTION_URL;
  window.location.reload();
};

const TOKEN_KEY = 'auth_token';
export const tokenService = {
  setToken: (token: string) => localStorage.setItem(TOKEN_KEY, token),
  getToken: () => localStorage.getItem(TOKEN_KEY),
  removeToken: () => localStorage.removeItem(TOKEN_KEY),
  isAuthenticated: () => !!localStorage.getItem(TOKEN_KEY),
};

export class ApiErrorHandler {
  private static messageMap: Record<string, string> = {
    "The provided credentials are incorrect.": "Email or password incorrect",
    "The email has already been taken.": "Email already registered",
    "validation.unique": "Email already registered",
    "The phone number has already been taken.": "Phone already registered",
    "Invalid phone number format. Must be a valid KSA phone number.": "Invalid phone format",
    "Phone number already registered.": "Phone already registered",
    "Phone number already in use by another account.": "Phone in use",
    "The new password confirmation does not match.": "Passwords don't match",
    "Unauthenticated.": "Please log in",
    "Token has expired or is invalid.": "Session expired",
    "Invalid verification code.": "Code incorrect or expired",
    "The profile photo must not be greater than 4MB.": "Image too large"
  };

  static getFriendlyMessage(message: string): string {
    return this.messageMap[message] || message;
  }

  static async handleResponse(response: Response) {
    if (response.ok) return await response.json();

    let data;
    try {
      const text = await response.text();
      data = JSON.parse(text);
    } catch (e) {
      if (response.status >= 500) {
        throw new Error("Server error. Try later.");
      }
      throw new Error("An unexpected error occurred");
    }

    if (response.status === 401) {
      window.dispatchEvent(new Event(AUTH_SESSION_EXPIRED));
      throw new Error(this.getFriendlyMessage(data.message || "Session expired"));
    }

    if (response.status === 422) {
      const error: any = new Error(this.getFriendlyMessage(data.message || "Validation failed"));
      error.status = 422;
      error.errors = data.errors;
      error.blockers = data.blockers;
      error.message_ar = data.message_ar;
      throw error;
    }

    const error: any = new Error(this.getFriendlyMessage(data.message || data.error || "API Request Failed"));
    error.blockers = data.blockers;
    error.message_ar = data.message_ar;
    throw error;
  }
}

import {
  WalletResponse, StudentPaymentMethod, AuthResponse, ReferenceItem,
  TeacherSubject, TeacherSubjectDetail, BankReference, BankAccount, UserData, TeacherProfile,
  BookingPayload, PaymentPayload, Course, Session, Booking, Certificate,
  CourseCategory, CoursePayload, AvailableTime, AvailabilityPayload,
  AdminUser, AdminTeacher, AdminBooking, AdminDispute, PayoutRequest, Service,
  Ad, AdPayload, AdminService, AdminOrder, TeacherApplication, PlatformPercentage,
  RevenueAnalytics, CalculatorResults, AppConfig, AppVersion, MaintenanceMode,
   TermsConditions, TermsConditionsPayload, SessionsPackage, UserFullProfile, AdminPayment,
  ApiAnalyticsStats, ApiStatistic, SystemLogEntry, ActivityRecord, ActivityRecordStats, ActivityRecordGroupedStats,
  AppNotification, BooksModel, SavedCard, StudentSubscription, StudentPackage,
  CheckoutResponse, PaymentStatusResponse, StudentOrder, BookingDetails,
  Instruction, InstructionPayload,
  AdminConsultation, ConsultationCategoryView, ConsultationTeacherOption,
  MarketingAnnouncement, MarketingAnnouncementPayload
} from '../Utils/types';

export type {
  AuthResponse, UserData, TeacherProfile, TeacherSubject, TeacherSubjectDetail,
  BookingPayload, PaymentPayload, Booking, Session, Certificate,
  Course, CourseCategory, CoursePayload, AvailableTime, AvailabilityPayload,
  ReferenceItem, StudentPaymentMethod, BankReference, BankAccount, WalletResponse,
  AdminUser, AdminTeacher, AdminBooking, AdminDispute, PayoutRequest, Service,
  Ad, AdPayload, AdminService, AdminOrder, TeacherApplication, PlatformPercentage,
  RevenueAnalytics, CalculatorResults, AppConfig, AppVersion, MaintenanceMode,
  TermsConditions, TermsConditionsPayload, SessionsPackage, UserFullProfile, AdminPayment,
  ApiAnalyticsStats, ApiStatistic, SystemLogEntry, ActivityRecord, ActivityRecordStats, ActivityRecordGroupedStats,
  AppNotification, BooksModel, SavedCard, StudentSubscription, StudentPackage,
  CheckoutResponse, PaymentStatusResponse, StudentOrder, BookingDetails,
  Instruction, InstructionPayload,
  MarketingAnnouncement, MarketingAnnouncementPayload,
  AppConfigSettings
};

export const AUTH_SESSION_EXPIRED = 'auth:session-expired';

const extractArray = (response: any): any[] => {
  if (!response) return [];
  let rawData = response;

  if (response.data) {
    rawData = response.data;
    if (rawData.data && Array.isArray(rawData.data)) {
      rawData = rawData.data;
    }
  }

  if (Array.isArray(rawData)) {
    if (rawData.length > 0 && Array.isArray(rawData[0])) {
      return rawData.flat(Infinity);
    }
    return rawData;
  }

  if (response.users && Array.isArray(response.users)) return response.users;
  if (rawData && rawData.users && Array.isArray(rawData.users)) return rawData.users;
  if (rawData && rawData.teachers && Array.isArray(rawData.teachers)) return rawData.teachers;
  if (rawData && rawData.bookings && Array.isArray(rawData.bookings)) return rawData.bookings;
  if (rawData && rawData.disputes && Array.isArray(rawData.disputes)) return rawData.disputes;
  if (rawData && rawData.ads && Array.isArray(rawData.ads)) return rawData.ads;
  if (response.education_levels && Array.isArray(response.education_levels)) return response.education_levels;
  if (rawData && rawData.education_levels && Array.isArray(rawData.education_levels)) return rawData.education_levels;
  if (response.classes && Array.isArray(response.classes)) return response.classes;
  if (response.subject && Array.isArray(response.subject)) return response.subject;
  if (response.subjects && Array.isArray(response.subjects)) return response.subjects;

  return [];
};

const extractPaginatedData = (response: any) => {
  if (!response) return { items: [], total: 0, currentPage: 1, lastPage: 1, perPage: 25 };

  if (Array.isArray(response)) {
    return { items: response, total: response.length, currentPage: 1, lastPage: 1, perPage: response.length || 25 };
  }

  const payload = response?.data ?? response;
  const items = payload?.data && Array.isArray(payload.data) ? payload.data : Array.isArray(payload) ? payload : [];

  return {
    items,
    total: Number(payload?.total ?? items.length ?? 0),
    currentPage: Number(payload?.current_page ?? 1),
    lastPage: Number(payload?.last_page ?? Math.max(1, Math.ceil((Number(payload?.total ?? items.length) || 0) / (Number(payload?.per_page) || 25)))),
    perPage: Number(payload?.per_page ?? 25),
  };
};

const fetchWithAuth = async (endpoint: string, options: RequestInit = {}) => {
  const token = tokenService.getToken();
  const clientTimezone = typeof Intl !== 'undefined' ? Intl.DateTimeFormat().resolvedOptions().timeZone : 'Asia/Riyadh';

  const headers: HeadersInit = {
    'Accept': 'application/json',
    'ngrok-skip-browser-warning': 'true',
    'Bypass-Tunnel-Reminder': 'true',
    'cf-nnt': '1',
    'X-Requested-With': 'XMLHttpRequest',
    'Cache-Control': 'no-cache',
    'X-Timezone': clientTimezone,
    ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
    ...options.headers,
  };

  if (!(options.body instanceof FormData)) {
    (headers as any)['Content-Type'] = 'application/json';
  }

  const fullUrl = `${API_BASE_URL}${endpoint}`;

  const controller = new AbortController();
  const timeoutId = setTimeout(() => controller.abort(), 30000); // 30s timeout

  try {
    const response = await fetch(fullUrl, {
      ...options,
      headers,
      signal: controller.signal
    });

    clearTimeout(timeoutId);

    // Check for HTML response (Cloudflare/Firewall)
    const contentType = response.headers.get('content-type');
    if ((options.headers as Record<string, string> | undefined)?.['X-Download'] === 'true') {
      return await response.blob();
    }
    if (contentType && contentType.includes('text/html')) {
      throw new Error("The API returned HTML. Cloudflare or a firewall might be blocking the request.");
    }

    return await ApiErrorHandler.handleResponse(response);
  } catch (error: any) {
    clearTimeout(timeoutId);
    if (error.name === 'AbortError') {
      throw new Error("Connection timeout. Try again.");
    }
    if (error.name === 'TypeError' && error.message === 'Failed to fetch') {
      // Check if navigator is offline
      if (!navigator.onLine) {
        throw new Error("No internet. Check connection and retry.");
      }
      throw new Error(`Network Connection Failed: ${API_BASE_URL}`);
    }
    throw error;
  }
};

export const fetchWithProgress = (endpoint: string, options: { method?: string, body: FormData, onProgress: (pct: number) => void }) => {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    const fullUrl = `${API_BASE_URL}${endpoint}`;
    const token = tokenService.getToken();

    xhr.open(options.method || 'POST', fullUrl);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    if (token) {
      xhr.setRequestHeader('Authorization', `Bearer ${token}`);
    }

    xhr.upload.onprogress = (e) => {
      if (e.lengthComputable) {
        const percentComplete = (e.loaded / e.total) * 100;
        options.onProgress(Math.round(percentComplete));
      }
    };

    xhr.onload = async () => {
      if (xhr.status === 401) {
        window.dispatchEvent(new Event(AUTH_SESSION_EXPIRED));
        return reject(new Error("Session expired"));
      }

      try {
        const data = JSON.parse(xhr.responseText);
        if (xhr.status >= 200 && xhr.status < 300) {
          if (data && data.success === false) {
            reject(new Error(data.message_ar || data.message || "Upload failed"));
          } else {
            resolve(data);
          }
        } else {
          reject(new Error(data.message_ar || data.message || data.error || "Upload failed"));
        }
      } catch (e) {
        if (xhr.status === 413) {
          reject(new Error("حجم الفيديو يتجاوز الحد المسموح به على الخادم"));
        } else if (xhr.status >= 500) {
          reject(new Error("خطأ في الخادم أثناء رفع الفيديو، يرجى المحاولة لاحقاً"));
        } else {
          reject(new Error("Invalid server response"));
        }
      }
    };

    xhr.onerror = () => reject(new Error("Network Error"));
    xhr.send(options.body);
  });
};

export const authService = {
  login: (credentials: any) => fetchWithAuth('/auth/login', { method: 'POST', body: JSON.stringify(credentials) }),
  register: (data: any) => fetchWithAuth('/auth/register', { method: 'POST', body: JSON.stringify(data) }),
  registerTeacherWeb: (data: any) => fetchWithAuth('/auth/register-teacher-web', { method: 'POST', body: JSON.stringify(data) }),
  verifyCode: (data: { user_id: number, code: string }) => fetchWithAuth('/auth/verify', { method: 'POST', body: JSON.stringify(data) }),
  resendCode: (data: { user_id: number }) => fetchWithAuth('/auth/resend-code', { method: 'POST', body: JSON.stringify(data) }),
  getProfile: () => fetchWithAuth(`/auth/user/details?_t=${Date.now()}`),
  getUserDetails: () => fetchWithAuth('/auth/user/details'),
  logout: () => fetchWithAuth('/auth/logout', { method: 'POST' }),
  deleteAccount: () => fetchWithAuth('/auth/user', { method: 'DELETE' }),
  requestLoginOtp: (data: { email?: string, phone_number?: string }) => fetchWithAuth('/auth/login-otp/request', { method: 'POST', body: JSON.stringify(data) }),
  verifyLoginOtp: (data: { user_id: number, code: string, fcm_token?: string }) => fetchWithAuth('/auth/login-otp/verify', { method: 'POST', body: JSON.stringify(data) }),
  socialLogin: (payload: {
    provider: 'google' | 'apple';
    id_token: string;
    role_id?: number;
    first_name?: string;
    last_name?: string;
    email?: string;
    fcm_token?: string;
    device_type?: string;
    timezone?: string;
    appsflyer_id?: string;
  }) => fetchWithAuth('/auth/social-login', { method: 'POST', body: JSON.stringify(payload) }),
  getSocialLoginEnabled: async (): Promise<boolean> => {
    try {
      const response = await fetch(`${API_BASE_URL}/app-config?platform=web`);
      if (!response.ok) return true;
      const json = await response.json();
      const data = json?.data || json;
      const isEnabled = typeof data?.social_login_enabled === 'boolean'
        ? data.social_login_enabled
        : (typeof data?.enable_social_login === 'boolean' ? data.enable_social_login : true);
      try {
        localStorage.setItem('social_login_enabled', JSON.stringify(isEnabled));
      } catch (e) {}
      return isEnabled;
    } catch {
      return true;
    }
  },
};

export const profileService = {
  updateProfile: (data: FormData) => {
    if (!data.has('_method')) data.append('_method', 'PUT');
    return fetchWithAuth('/profile/profile/update', { method: 'POST', body: data });
  },
  updateProfileWithProgress: (data: FormData, onProgress?: (pct: number) => void) => {
    if (!data.has('_method')) data.append('_method', 'PUT');
    return fetchWithProgress('/profile/profile/update', {
      method: 'POST',
      body: data,
      onProgress: onProgress || (() => {}),
    });
  },
  updateProfileFull: (data: FormData) => {
    if (!data.has('_method')) data.append('_method', 'PUT');
    return fetchWithAuth('/profile/profile/update', { method: 'POST', body: data });
  },
};

export const teacherService = {
  saveFcmToken: (token: string) => fetchWithAuth('/teacher/save-fcm-token', { method: 'POST', body: JSON.stringify({ fcm_token: token }) }),
  getEducationLevels: () => fetchWithAuth('/teacher/education-levels').then(extractArray),
  getClassesByLevel: (levelId: number) => fetchWithAuth(`/teacher/classes/${levelId}`).then(extractArray),
  getSubjectsByClass: (classId: number) => fetchWithAuth(`/teacher/subjectsClasses/${classId}`).then(extractArray),
  getServicesList: () => fetchWithAuth('/teacher/services').then(extractArray),
  getTeacherServices: () => fetchWithAuth('/teacher/get-services').then(res => res.data || res),
  addTeacherService: (payload: { service_id: number }) => fetchWithAuth('/teacher/teacher-service', { method: 'POST', body: JSON.stringify(payload) }),
  deleteTeacherService: (serviceId: number) => fetchWithAuth(`/teacher/teacher-service/${serviceId}`, { method: 'DELETE' }),
  setTeacherService: (payload: { service_id: number }) => fetchWithAuth('/teacher/teacher-service', { method: 'PUT', body: JSON.stringify(payload) }),
  uploadTeacherCertificate: (formData: FormData) => fetchWithAuth('/teacher/teacher-upload-certificate', { method: 'POST', body: formData }),
  updateInfo: (data: any) => fetchWithAuth('/profile/teacher/info', { method: 'POST', body: JSON.stringify(data) }),
  addSubjects: (subject_ids: number[]) => fetchWithAuth('/teacher/subjects', { method: 'POST', body: JSON.stringify({ subjects_id: subject_ids }) }),
  getSubjects: () => fetchWithAuth('/teacher/subjects').then(extractArray),
  deleteSubject: (id: number) => fetchWithAuth(`/teacher/subjects/${id}`, { method: 'DELETE' }),
  getAvailability: () => fetchWithAuth('/teacher/availability').then(extractArray),
  saveAvailability: (payload: AvailabilityPayload) => fetchWithAuth('/teacher/availability', { method: 'POST', body: JSON.stringify(payload) }),
  deleteAvailability: (id: number) => fetchWithAuth(`/teacher/availability/${id}`, { method: 'DELETE' }),
  getGroupClasses: () => fetchWithAuth('/teacher/group-classes').then(extractArray),
  getGroupClass: (id: number) => fetchWithAuth(`/teacher/group-classes/${id}`).then(res => res.data || res),
  createGroupClass: (data: any) => fetchWithAuth('/teacher/group-classes', { method: 'POST', body: JSON.stringify(data) }),
  updateGroupClass: (id: number, data: any) => fetchWithAuth(`/teacher/group-classes/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteGroupClass: (id: number) => fetchWithAuth(`/teacher/group-classes/${id}`, { method: 'DELETE' }),
  addGroupClassLessons: (id: number, data: any) => fetchWithAuth(`/teacher/group-classes/${id}/lessons`, { method: 'POST', body: JSON.stringify(data) }),
  addGroupClassLesson: (id: number, data: any) => fetchWithAuth(`/teacher/group-classes/${id}/lesson`, { method: 'POST', body: JSON.stringify(data) }),
  deleteGroupClassLesson: (classId: number, lessonId: number) => fetchWithAuth(`/teacher/group-classes/${classId}/lessons/${lessonId}`, { method: 'DELETE' }),
  getGroupAvailability: () => fetchWithAuth('/teacher/group-availability').then(extractArray),
  addGroupAvailability: (data: any) => fetchWithAuth('/teacher/group-availability', { method: 'POST', body: JSON.stringify(data) }),
  deleteGroupAvailability: (id: number) => fetchWithAuth(`/teacher/group-availability/${id}`, { method: 'DELETE' }),
  getCourses: () => fetchWithAuth('/teacher/courses').then(extractArray),
  createCourse: (data: FormData) => fetchWithAuth('/teacher/courses', { method: 'POST', body: data }),
  updateCourse: (id: number, data: any) => fetchWithAuth(`/teacher/courses/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteCourse: (id: number) => fetchWithAuth(`/teacher/courses/${id}`, { method: 'DELETE' }),
  getTeacherSessions: () => fetchWithAuth('/teacher/sessions').then(extractArray),
  startSession: (id: number) => fetchWithAuth(`/teacher/sessions/${id}/start`, { method: 'POST' }),
  endSession: (id: number) => fetchWithAuth(`/teacher/sessions/${id}/end`, { method: 'POST' }),
  getWallet: () => fetchWithAuth('/teacher/wallet').then(res => res.data || res),
  getBankAccounts: () => fetchWithAuth('/teacher/payment-methods').then(extractArray),
  withdraw: (data: { amount: number, payment_method_id?: number }) => fetchWithAuth('/teacher/wallet/withdraw', { method: 'POST', body: JSON.stringify(data) }),
  cancelWithdrawal: (id: number) => fetchWithAuth(`/teacher/wallet/withdrawals/${id}`, { method: 'DELETE' }),
  addPaymentMethod: (data: any) => fetchWithAuth('/teacher/payment-methods', { method: 'POST', body: JSON.stringify(data) }),
  updatePaymentMethod: (id: number, data: any) => fetchWithAuth(`/teacher/payment-methods/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deletePaymentMethod: (id: number) => fetchWithAuth(`/teacher/payment-methods/${id}`, { method: 'DELETE' }),
  setDefaultPaymentMethod: (id: number) => fetchWithAuth(`/teacher/payment-methods/set-default/${id}`, { method: 'PUT' }),
  togglePackageOnOff: (value: boolean) => fetchWithAuth('/teacher/packages/on-off', { method: 'PUT', body: JSON.stringify({ package_on_off: value ? '1' : '0' }) }),
  toggleTakafulOnOff: (value: boolean) => fetchWithAuth('/teacher/takaful/on-off', { method: 'PUT', body: JSON.stringify({ takaful_on_off: value ? '1' : '0' }) }),
  getActiveStatus: () => fetchWithAuth('/teacher/active-status').then(res => res?.data ?? res),
  updateActiveStatus: (isActive: boolean) => fetchWithAuth('/teacher/active-status', { method: 'PUT', body: JSON.stringify({ is_active: isActive }) }),
  getTeacherOrders: (params?: { status?: string; created_at?: string }) => {
    const q = new URLSearchParams();
    if (params?.status && params.status !== 'all') q.set('status', params.status);
    if (params?.created_at) q.set('created_at', params.created_at);
    const queryString = q.toString() ? `?${q.toString()}` : '';
    return fetchWithAuth(`/teacher/orders/browse${queryString}`).then(res => res?.data ?? res);
  },
  applyForOrder: (orderId: number, message?: string) =>
    fetchWithAuth(`/teacher/orders/${orderId}/apply`, {
      method: 'POST',
      body: JSON.stringify(message ? { message } : {}),
    }),
  getMyApplications: () => fetchWithAuth('/teacher/my-applications').then(res => res?.data ?? res),
  cancelApplication: (id: number) => fetchWithAuth(`/teacher/applications/${id}`, { method: 'DELETE' }),
  getPackages: () => fetchWithAuth('/packages').then(res => res?.data ?? res),
  getWithdrawalCards: () => fetchWithAuth('/user/cards').then(res => res?.data ?? res),
  addWithdrawalCard: (data: any) => fetchWithAuth('/user/cards', { method: 'POST', body: JSON.stringify(data) }).then(res => res?.data ?? res),
  updateWithdrawalCard: (id: number, data: any) => fetchWithAuth(`/user/cards/${id}`, { method: 'PUT', body: JSON.stringify(data) }).then(res => res?.data ?? res),
  deleteWithdrawalCard: (id: number) => fetchWithAuth(`/user/cards/${id}`, { method: 'DELETE' }),
  setDefaultWithdrawalCard: (id: number) => fetchWithAuth(`/user/cards/${id}/default`, { method: 'POST', body: JSON.stringify({}) }),
  getWithdrawalMethods: () => fetchWithAuth('/teacher/withdrawal-methods').then(res => res?.data ?? res).catch(() => ({ isBankAccountActive: true, isCardActive: true })),
  getTeacherDetails: (teacherId: number) => fetchWithAuth(`/teachers/${teacherId}`).then(res => res?.data ?? res),
  getTeachers: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    const endpoint = query ? `/teachers?${query}` : '/teachers';
    return fetchWithAuth(endpoint).then(extractArray);
  },
  // Consultations assigned to me
  getConsultations: () => fetchWithAuth('/teacher/consultations').then(res => res.data || []),
  getConsultationDetails: (id: number) => fetchWithAuth(`/teacher/consultations/${id}`).then(res => res.data || res),
  scheduleConsultation: (id: number, data: { scheduled_date: string; scheduled_start_time: string; scheduled_end_time: string; admin_notes?: string }) =>
    fetchWithAuth(`/teacher/consultations/${id}/schedule`, { method: 'POST', body: JSON.stringify(data) }),

  // Teacher Marketing & Profile Boost
  getMarketingPlans: () => fetchWithAuth('/teacher/marketing/plans').then(res => res?.data ?? res),
  getMarketingStatus: () => fetchWithAuth('/teacher/marketing/status').then(res => res?.data ?? res),
  subscribeMarketing: (formDataOrJson: FormData | any) => {
    const isFormData = formDataOrJson instanceof FormData;
    return fetchWithAuth('/teacher/marketing/subscribe', {
      method: 'POST',
      body: isFormData ? formDataOrJson : JSON.stringify(formDataOrJson),
    });
  },
  confirmMarketingPayment: (subscriptionId: number) =>
    fetchWithAuth('/teacher/marketing/confirm-payment', {
      method: 'POST',
      body: JSON.stringify({ subscription_id: subscriptionId }),
    }),
  updateMarketingBanner: (formData: FormData) =>
    fetchWithAuth('/teacher/marketing/update-banner', {
      method: 'POST',
      body: formData,
    }),
};

export const abilityService = {
  // القائمة العامة لجميع القدرات: GET /abilities -> {success, data: [...]}
  getAll: () => fetchWithAuth('/abilities').then(res => extractArray(res?.data ?? res)),
  // قدرات المعلم: GET /teacher/abilities/{teacherId} -> {data: {abilities: [...]}}
  getTeacherAbilities: (teacherId: number) =>
    fetchWithAuth(`/teacher/abilities/${teacherId}`).then(res => {
      const list = res?.data?.abilities ?? res?.abilities ?? [];
      return Array.isArray(list) ? list : [];
    }),
  // مزامنة كاملة (مثل فلاتر: الحالي + الجديد): POST /teacher/abilities {ability_ids}
  saveTeacherAbilities: (ability_ids: number[]) =>
    fetchWithAuth('/teacher/abilities', { method: 'POST', body: JSON.stringify({ ability_ids }) }).then(res => {
      const list = res?.data?.abilities ?? res?.abilities ?? [];
      return Array.isArray(list) ? list : [];
    }),
  // حذف قدرة واحدة: DELETE /teacher/abilities/{abilityId}
  deleteTeacherAbility: (abilityId: number) =>
    fetchWithAuth(`/teacher/abilities/${abilityId}`, { method: 'DELETE' }),
};

export const languageService = {
  getAll: () => fetchWithAuth('/language-study').then(res => {
    const raw = res?.data ?? res;
    if (Array.isArray(raw)) {
      return raw.map((item: any) => (item?.language ? item.language : item)).filter(Boolean);
    }
    return [];
  }),
  getTeacherLanguages: (teacherId: number) =>
    fetchWithAuth(`/teacher/language-study/${teacherId}`).then(res => {
      const list = res?.data?.languages ?? res?.languages ?? res?.data ?? [];
      return Array.isArray(list) ? list : [];
    }).catch(err => {
      if (err?.status === 404) return [];
      return [];
    }),
  addTeacherLanguages: (languageIds: number[]) =>
    fetchWithAuth('/teacher/language-study/languages', {
      method: 'POST',
      body: JSON.stringify({ language_ids: languageIds }),
    }).then(res => {
      const list = res?.data?.languages ?? res?.languages ?? res?.data ?? [];
      return Array.isArray(list) ? list : [];
    }),
  updateTeacherLanguages: (languageIds: number[]) =>
    fetchWithAuth('/teacher/language-study/languages', {
      method: 'PUT',
      body: JSON.stringify({ language_ids: languageIds }),
    }).then(res => {
      const list = res?.data?.languages ?? res?.languages ?? res?.data ?? [];
      return Array.isArray(list) ? list : [];
    }),
  deleteTeacherLanguage: (languageId: number) =>
    fetchWithAuth(`/teacher/language-study/${languageId}`, { method: 'DELETE' }),
};

export const studentService = {
  saveFcmToken: (token: string) => fetchWithAuth('/student/save-fcm-token', { method: 'POST', body: JSON.stringify({ fcm_token: token }) }),
  getServices: () => fetchWithAuth('/services').then(extractArray),
  getSubjects: () => fetchWithAuth('/common-subjects').then(extractArray),
  getSubjectsByClass: (classId: number) => fetchWithAuth(`/subjectsClasses/${classId}`).then(extractArray),
  getEducationLevels: () => fetchWithAuth('/education-levels').then(extractArray),
  getClasses: (levelId: number) => fetchWithAuth(`/classes/${levelId}`).then(extractArray),
  getReferenceSubjects: (classId: number) => fetchWithAuth(`/subjectsClasses/${classId}`).then(extractArray),
  getLanguages: () => fetchWithAuth('/language-study').then(res => {
    const data = Array.isArray(res.data) ? res.data : [];
    return data.map((item: any) => item.language).filter(Boolean);
  }),
  getTeachers: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    const endpoint = query ? `/teachers?${query}` : '/teachers';
    const fallbackEndpoint = query ? `/student/teachers?${query}` : '/student/teachers';
    return fetchWithAuth(endpoint)
      .catch(() => fetchWithAuth(fallbackEndpoint))
      .then(extractArray);
  },
  getTeachersPaginated: (filters: any = {}, page: number = 1) => {
    const params: any = { ...filters, page };
    Object.keys(params).forEach(k => (params[k] === '' || params[k] === undefined || params[k] === null) && delete params[k]);
    const query = new URLSearchParams(params).toString();
    const endpoint = query ? `/teachers?${query}` : '/teachers';
    const fallbackEndpoint = query ? `/student/teachers?${query}` : '/student/teachers';
    return fetchWithAuth(endpoint)
      .catch(() => fetchWithAuth(fallbackEndpoint))
      .then(res => ({
        teachers: Array.isArray(res.data) ? res.data : [],
        pagination: res.pagination || { current_page: 1, last_page: 1, per_page: 10, total: 0 },
      }));
  },
  getTeacherById: (id: number) =>
    fetchWithAuth(`/teachers/${id}`)
      .catch(() => fetchWithAuth(`/student/teachers/${id}`))
      .then(res => res.data || res),
  getCourseCategories: () => fetchWithAuth('/categories').then(res => res.data || []),
  getCourses: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/student/courses?${query}`).then(extractArray);
  },
  getCoursesPaginated: (filters: any = {}, page: number = 1) => {
    const params: any = { ...filters, page, per_page: filters.per_page || 10 };
    Object.keys(params).forEach(k => (params[k] === '' || params[k] === undefined || params[k] === null) && delete params[k]);
    const query = new URLSearchParams(params).toString();
    return fetchWithAuth(`/student/courses?${query}`).then(res => ({
      courses: Array.isArray(res.data) ? res.data : [],
      pagination: res.pagination || { current_page: 1, last_page: 1, per_page: 10, total: 0 },
    }));
  },
  // --- Booking API (matching Android app) ---
  getTimeslotSessionDate: (slotId: number, sessionsCount = 1) =>
    fetchWithAuth(`/student/timeslots/${slotId}/session-date?sessions_count=${sessionsCount}`),
  createBooking: (data: any) => fetchWithAuth('/student/booking', { method: 'POST', body: JSON.stringify(data) }),
  getTeacherGroupClasses: (teacherId: number) => fetchWithAuth(`/teachers/${teacherId}/group-classes`).then(extractArray),
  bookGroupClass: (data: { group_class_id: number; teacher_id: number; lesson_ids: number[]; subscription_id?: number; special_requests?: string }) =>
    fetchWithAuth('/student/group-class/booking', { method: 'POST', body: JSON.stringify(data) }),
  getGroupClassBookingDetails: (bookingId: number) => fetchWithAuth(`/student/group-class/booking/${bookingId}`).then(res => res.data || res),
  getStudentGroupClassSessions: (status?: string) => {
    const query = status && status !== 'all' ? `?status=${encodeURIComponent(status)}` : '';
    return fetchWithAuth(`/student/group-class-sessions${query}`).then(extractArray);
  },
  joinGroupClassSession: (sessionId: number) => fetchWithAuth(`/student/group-class-sessions/${sessionId}/join`, { method: 'POST' }),
  getBookings: () => fetchWithAuth('/student/booking').then(extractArray),
  getBookingsPaginated: (status: string = 'all', page: number = 1, perPage: number = 10) => {
    const query = new URLSearchParams();
    if (status && status !== 'all') query.set('status', status);
    query.set('page', String(page));
    query.set('per_page', String(perPage));
    return fetchWithAuth(`/student/booking?${query.toString()}`).then(res => {
      const raw = res?.data;
      const bookings = Array.isArray(raw)
        ? raw
        : (Array.isArray(raw?.data) ? raw.data : (Array.isArray(res?.bookings) ? res.bookings : []));
      const pagination = res?.pagination || (raw && raw.current_page ? {
        current_page: raw.current_page,
        last_page: raw.last_page,
        per_page: raw.per_page,
        total: raw.total,
      } : { current_page: 1, last_page: 1, per_page: 10, total: 0 });
      return { bookings, pagination };
    });
  },
  getBookingDetails: (bookingId: number) => fetchWithAuth(`/student/booking/${bookingId}`).then(res => res.data || res),
  cancelBooking: (bookingId: number) =>
    fetchWithAuth(`/student/booking/${bookingId}/cancel`, { method: 'PUT' }),
  // --- Payment API (Moyasar checkout) ---
  createCheckout: (data: { booking_id: number; currency?: string; payment_brand?: string; saved_card_id?: number; callback_url?: string }) =>
    fetchWithAuth('/student/payments/checkout', { method: 'POST', body: JSON.stringify(data) }),
  checkPaymentStatus: (data: { payment_id: string; save_card?: boolean }) =>
    fetchWithAuth('/student/payments/status', { method: 'POST', body: JSON.stringify(data) }),
  getSavedCards: () => fetchWithAuth('/student/payments/saved-cards').then(res => res.data?.saved_cards || []),
  deleteSavedCard: (id: number) => fetchWithAuth(`/student/payments/saved-cards/${id}`, { method: 'DELETE' }),
  setDefaultSavedCard: (id: number) => fetchWithAuth(`/student/payments/saved-cards/${id}/default`, { method: 'POST' }),
  // --- Direct card payment (legacy / alternative) ---
  processPayment: (data: any) => fetchWithAuth('/student/booking/pay', { method: 'POST', body: JSON.stringify(data) }),
  // --- Subscriptions (Packages) ---
  getSubscriptions: () => fetchWithAuth('/student/subscriptions').then(res => res.data || []),
  getSubscriptionDetails: (id: number) => fetchWithAuth(`/student/subscriptions/${id}`),
  bookWithSubscription: (subscriptionId: number, data: { availability_slot_id: number; teacher_id: number; sessions_count: number }) =>
    fetchWithAuth(`/student/subscriptions/${subscriptionId}/book`, { method: 'POST', body: JSON.stringify(data) }),
  getPublicPackages: () => fetchWithAuth('/packages').then(res => res.data || []),
  purchasePackage: (data: { package_id: number; payment_method: string }) =>
    fetchWithAuth('/student/packages/purchase', { method: 'POST', body: JSON.stringify(data) }),
  getServicePreferences: () => fetchWithAuth('/student/service-preferences').then(res => res.data || []),
  updateServicePreferences: (hidden_service_ids: number[]) =>
    fetchWithAuth('/student/service-preferences', { method: 'POST', body: JSON.stringify({ hidden_service_ids }) }),
  // --- Orders (Student requests for teachers) ---
  getOrders: () => fetchWithAuth('/student/orders').then(res => res.data || []),
  createOrder: (data: any) => fetchWithAuth('/student/orders', { method: 'POST', body: JSON.stringify(data) }),
  updateOrder: (id: number, data: any) => fetchWithAuth(`/student/orders/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteOrder: (id: number) => fetchWithAuth(`/student/orders/${id}`, { method: 'DELETE' }),
  getOrderApplications: (orderId: number) => fetchWithAuth(`/student/orders/${orderId}/applications`),
  acceptApplication: (orderId: number, applicationId: number) =>
    fetchWithAuth(`/student/orders/${orderId}/applications/${applicationId}/accept`, { method: 'POST' }),
  // --- Course Enrollment ---
  enrollCourse: (courseId: number, data: { availability_slot_id?: number; course_group_id?: number; note?: string }) =>
    fetchWithAuth(`/student/courses/${courseId}/enroll`, { method: 'POST', body: JSON.stringify(data) }),
  // --- Sessions ---
  getSessions: () => fetchWithAuth('/student/sessions').then(extractArray),
  getSessionsPaginated: (page: number = 1, perPage: number = 15) =>
    fetchWithAuth(`/student/sessions?page=${page}&per_page=${perPage}`).then(res => ({
      sessions: Array.isArray(res.data) ? res.data : [],
      pagination: res.pagination || { current_page: 1, last_page: 1, per_page: 15, total: 0 },
    })),
  joinSession: (id: number) => fetchWithAuth(`/student/sessions/${id}/join`, { method: 'POST' }),
  getChatToken: (sessionId: number) => fetchWithAuth(`/student/sessions/${sessionId}/chat-token`, { method: 'POST' }),
  getSessionDetails: (id: number) => fetchWithAuth(`/student/sessions/${id}`),
  // --- Consultations ---
  getConsultationCategories: (): Promise<ConsultationCategoryView[]> =>
    fetchWithAuth('/student/consultation/categories').then(extractArray),
  createConsultation: (data: any) => fetchWithAuth('/student/consultations', { method: 'POST', body: JSON.stringify(data) }),
  getConsultations: () => fetchWithAuth('/student/consultations').then(res => res.data || []),
  getConsultationDetails: (id: number) => fetchWithAuth(`/student/consultations/${id}`).then(res => res.data || res),
  cancelConsultation: (id: number) => fetchWithAuth(`/student/consultations/${id}/cancel`, { method: 'POST' }),
  toggleFavorite: (teacherId: number) => fetchWithAuth(`/student/favorites/${teacherId}/toggle`, { method: 'POST' }),
  getFavorites: () => fetchWithAuth('/student/favorites'),
  getTeacherSessions: (teacherId: number) => fetchWithAuth(`/student/teachers/${teacherId}/sessions`).then(extractArray),
  getPaymentMethods: () => fetchWithAuth('/student/payment-methods').then(extractArray),
  addPaymentMethod: (data: any) => fetchWithAuth('/student/payment-methods', { method: 'POST', body: JSON.stringify(data) }),
  deletePaymentMethod: (id: number) => fetchWithAuth(`/student/payment-methods/${id}`, { method: 'DELETE' }),
  getSessionReview: (sessionId: number) => fetchWithAuth(`/sessions/${sessionId}/review`),
  addTeacherReview: (teacherId: number, data: { rating: number; comment?: string; session_id: number }) =>
    fetchWithAuth(`/teachers/${teacherId}/reviews`, { method: 'POST', body: JSON.stringify(data) }),
  getSessionComplaint: (sessionId: number) => fetchWithAuth(`/student/complaints/by-session/${sessionId}`),
  getComplaints: () => fetchWithAuth('/student/complaints/my').then(res => res.data || []),
  submitComplaint: (data: { session_id: number; teacher_id: number; reason: string }) =>
    fetchWithAuth('/student/complaints', { method: 'POST', body: JSON.stringify(data) }),
  getCertificates: () => fetchWithAuth('/student/certificates').then(extractArray),
  downloadInvoice: (id: number) => {
    const token = tokenService.getToken();
    const url = `${API_BASE_URL}/student/booking/${id}/invoice?token=${token}`;
    window.open(url, '_blank');
  },
  downloadCertificate: (id: number) => {
    const token = tokenService.getToken();
    const url = `${API_BASE_URL}/student/certificates/${id}/download?token=${token}`;
    window.open(url, '_blank');
  },
};

export const aiService = {
  send: (message: string) => fetchWithAuth('/ai/assistant', { method: 'POST', body: JSON.stringify({ message }) }),
  history: () => fetchWithAuth('/ai/assistant/history').then(res => {
    const data = Array.isArray(res.data) ? res.data : [];
    return data
      .slice()
      .reverse()
      .filter((m: any) => m && m.role && m.content);
  }),
  clear: () => fetchWithAuth('/ai/assistant', { method: 'DELETE' }),
};

export const adminService = {
  // Marketing notifications
  getMarketingNotifications: (params: Record<string, string | number> = {}) => {
    const query = new URLSearchParams(params as any).toString();
    return fetchWithAuth(`/admin/marketing/notifications${query ? `?${query}` : ''}`);
  },
getMarketingAudienceCount: (target_type: string, target_user_id?: number, target_user_ids?: number[]) => {
    const params: Record<string, string> = { target_type };
    if (target_user_id !== undefined) params.target_user_id = String(target_user_id);
    if (target_user_ids && target_user_ids.length) params.target_user_ids = target_user_ids.join(',');
    return fetchWithAuth(`/admin/marketing/notifications/audience-count?${new URLSearchParams(params).toString()}`);
  },
  searchMarketingUsers: (query: string, role?: number) => fetchWithAuth(`/admin/marketing/users/search?q=${encodeURIComponent(query)}${role ? `&role=${role}` : ''}`),
  sendMarketingNotification: (data: Record<string, unknown>) =>
    fetchWithAuth('/admin/marketing/notifications/send', { method: 'POST', body: JSON.stringify(data) }),

  // Marketing Announcements & Popups (Teacher / Student / Both)
  getMarketingAnnouncements: (filters: Record<string, any> = {}) => {
    const query = new URLSearchParams(filters as any).toString();
    return fetchWithAuth(`/admin/marketing-announcements${query ? `?${query}` : ''}`).then(res => res.data?.data || res.data || []);
  },
  getMarketingAnnouncementStats: () => fetchWithAuth('/admin/marketing-announcements/stats').then(res => res.data),
  getMarketingAnnouncement: (id: number) => fetchWithAuth(`/admin/marketing-announcements/${id}`).then(res => res.data),
  createMarketingAnnouncement: (formData: FormData | Record<string, any>) => {
    const isFormData = typeof FormData !== 'undefined' && formData instanceof FormData;
    return fetchWithAuth('/admin/marketing-announcements', {
      method: 'POST',
      body: isFormData ? formData : JSON.stringify(formData),
    });
  },
  updateMarketingAnnouncement: (id: number, formData: FormData | Record<string, any>) => {
    const isFormData = typeof FormData !== 'undefined' && formData instanceof FormData;
    return fetchWithAuth(`/admin/marketing-announcements/${id}`, {
      method: 'POST',
      body: isFormData ? formData : JSON.stringify(formData),
    });
  },
  toggleMarketingAnnouncement: (id: number) =>
    fetchWithAuth(`/admin/marketing-announcements/${id}/toggle`, { method: 'PUT' }),
  deleteMarketingAnnouncement: (id: number) =>
    fetchWithAuth(`/admin/marketing-announcements/${id}`, { method: 'DELETE' }),

  getDashboardData: () => fetchWithAuth('/admin/dashboard'),
  getStats: () => fetchWithAuth('/admin/stats'),
  getSystemReport: () => fetchWithAuth('/admin/reports/system').then(res => res.data ?? res),
  getUsers: (filters: any = {}) => {
    const params = { ...filters, per_page: Number(filters.per_page ?? 25) };
    const query = new URLSearchParams(params).toString();
    return fetchWithAuth(`/admin/users${query ? `?${query}` : ''}`).then((response) => {
      const paginated = extractPaginatedData(response);
      return {
        items: paginated.items,
        total: paginated.total,
        currentPage: paginated.currentPage,
        lastPage: paginated.lastPage,
        perPage: paginated.perPage,
      };
    });
  },
  exportUsers: (filters: Record<string, string>) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/users/export?${query}`, {
      headers: { 'X-Download': 'true' }
    });
  },
  createUser: (data: any) => fetchWithAuth('/admin/users', { method: 'POST', body: JSON.stringify(data) }),
  updateUser: (id: number, data: any) => fetchWithAuth(`/admin/users/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteUser: (id: number) => fetchWithAuth(`/admin/users/${id}`, { method: 'DELETE' }),
  suspendUser: (id: number) => fetchWithAuth(`/admin/users/${id}/suspend`, { method: 'PUT' }),
  activateUser: (id: number) => fetchWithAuth(`/admin/users/${id}/activate`, { method: 'PUT' }),
  resetUserPassword: (id: number, data: { new_password?: string }) => fetchWithAuth(`/admin/users/${id}/reset-password`, { method: 'PUT', body: JSON.stringify(data) }),
  verifyUser: (id: number, verified: boolean) => fetchWithAuth(`/admin/users/${id}/verify-teacher`, { method: 'PUT', body: JSON.stringify({ verified }) }),
  getTeachers: (page: number = 1, perPage: number = 25) => fetchWithAuth(`/admin/teachers?page=${page}&per_page=${perPage}`),
  exportTeachers: (format: 'xlsx' | 'pdf') => fetchWithAuth(`/admin/teachers/export?format=${format}`, { headers: { 'X-Download': 'true' } }),
  getTeacherDetails: (id: number) => fetchWithAuth(`/admin/teachers/${id}`),
  updateTeacherProfileByAdmin: (id: number, data: Record<string, any>) => fetchWithAuth(`/admin/teachers/${id}/profile`, { method: 'PUT', body: JSON.stringify(data) }),
  getTeacherEditOptions: () => fetchWithAuth('/admin/teacher-edit/options').then((response) => response?.data ?? response),
  getTeacherEditSubjects: (educationLevelId: number, classId: number, serviceIds: number[]) => {
    const params = new URLSearchParams({
      education_level_id: String(educationLevelId),
      class_id: String(classId),
    });
    serviceIds.forEach((id) => params.append('service_ids[]', String(id)));
    return fetchWithAuth(`/admin/teacher-edit/subjects?${params.toString()}`).then(extractArray);
  },
  getTeacherEditLanguages: () => fetchWithAuth('/admin/languages').then(extractArray),
  getBookings: (page: number = 1, perPage: number = 25, filters: Record<string, any> = {}) => {
    const params = new URLSearchParams({ page: String(page), per_page: String(perPage) });
    Object.entries(filters).forEach(([k, v]) => {
      if (v !== undefined && v !== null && v !== '') params.append(k, String(v));
    });
    return fetchWithAuth(`/admin/bookings?${params.toString()}`);
  },
  getBookingDetails: (id: number) => fetchWithAuth(`/admin/bookings/${id}`).then(res => res.data ?? res),
  exportBookings: (format: 'xlsx' | 'pdf', status = '') => fetchWithAuth(`/admin/bookings/export?format=${format}${status ? `&status=${encodeURIComponent(status)}` : ''}`, { headers: { 'X-Download': 'true' } }),
  getDisputes: () => fetchWithAuth('/admin/disputes').then(extractArray),
  getPayouts: () => fetchWithAuth('/admin/payout-requests').then(extractArray),
  approvePayout: (id: number, receipt: File) => {
    const formData = new FormData();
    formData.append('receipt', receipt);
    return fetchWithAuth(`/admin/payout-requests/${id}/approve`, { method: 'POST', body: formData });
  },
  rejectPayout: (id: number, reason: string) => fetchWithAuth(`/admin/payout-requests/${id}/reject`, { method: 'POST', body: JSON.stringify({ reject_reason: reason }) }),
  getServices: () => fetchWithAuth('/services').then(extractArray),

  // Course Management
  getCourses: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/courses${query ? `?${query}` : ''}`).then(extractArray);
  },
  getCourseDetails: (id: number) => fetchWithAuth(`/admin/courses/${id}`),
  approveCourse: (id: number) => fetchWithAuth(`/admin/courses/${id}/approve`, { method: 'PUT' }),
  rejectCourse: (id: number, reason: string) => fetchWithAuth(`/admin/courses/${id}/reject`, { method: 'PUT', body: JSON.stringify({ rejection_reason: reason }) }),
  updateCourseStatus: (id: number, status: 'published' | 'draft') => {
    return fetchWithAuth(`/admin/courses/${id}/status`, {
      method: 'PUT',
      body: JSON.stringify({ status }),
    });
  },
  deleteCourse: (id: number) => fetchWithAuth(`/admin/courses/${id}`, { method: 'DELETE' }),
  getPendingCourses: () => fetchWithAuth('/admin/courses/pending-approval').then(extractArray),
  featureCourse: (id: number, isFeatured: boolean) => fetchWithAuth(`/admin/courses/${id}/feature`, { method: 'PUT', body: JSON.stringify({ is_featured: isFeatured }) }),

  // Education Levels
  getEducationLevels: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/education-levels${query ? `?${query}` : ''}`).then(extractArray);
  },
  createEducationLevel: (data: any) => fetchWithAuth('/admin/education-levels', { method: 'POST', body: JSON.stringify(data) }),
  getEducationLevelDetails: (id: number) => fetchWithAuth(`/admin/education-levels/${id}`),
  updateEducationLevel: (id: number, data: any) => fetchWithAuth(`/admin/education-levels/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteEducationLevel: (id: number, force = false) => fetchWithAuth(`/admin/education-levels/${id}${force ? '/force' : ''}`, { method: 'DELETE' }),
  restoreEducationLevel: (id: number) => fetchWithAuth(`/admin/education-levels/${id}/restore`, { method: 'POST' }),

  // Classes
  getClasses: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/classes${query ? `?${query}` : ''}`).then(extractArray);
  },
  createClass: (data: any) => fetchWithAuth('/admin/classes', { method: 'POST', body: JSON.stringify(data) }),
  getClassDetails: (id: number) => fetchWithAuth(`/admin/classes/${id}`),
  updateClass: (id: number, data: any) => fetchWithAuth(`/admin/classes/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteClass: (id: number, force = false) => fetchWithAuth(`/admin/classes/${id}${force ? '/force' : ''}`, { method: 'DELETE' }),
  restoreClass: (id: number) => fetchWithAuth(`/admin/classes/${id}/restore`, { method: 'POST' }),

  // Subjects
  getSubjects: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/subjects${query ? `?${query}` : ''}`).then(extractArray);
  },
  createSubject: (data: any) => fetchWithAuth('/admin/subjects', { method: 'POST', body: JSON.stringify(data) }),
  getSubjectDetails: (id: number) => fetchWithAuth(`/admin/subjects/${id}`),
  updateSubject: (id: number, data: any) => fetchWithAuth(`/admin/subjects/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteSubject: (id: number, force = false) => fetchWithAuth(`/admin/subjects/${id}${force ? '/force' : ''}`, { method: 'DELETE' }),
  restoreSubject: (id: number) => fetchWithAuth(`/admin/subjects/${id}/restore`, { method: 'POST' }),

  // Ads Management
  getAds: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/ads${query ? `?${query}` : ''}`).then(res => res.data?.ads || res.ads || []);
  },
  createAd: (data: FormData) => fetchWithAuth('/admin/ads', { method: 'POST', body: data }),
  updateAd: (id: number, data: FormData) => fetchWithAuth(`/admin/ads/${id}`, { method: 'POST', body: data }),
  toggleAd: (id: number) => fetchWithAuth(`/admin/ads/${id}/toggle`, { method: 'PUT' }),
  deleteAd: (id: number) => fetchWithAuth(`/admin/ads/${id}`, { method: 'DELETE' }),

  // Settings Management
  getSettings: () => fetchWithAuth('/admin/settings'),
  getSettingsByGroup: (group: string) => fetchWithAuth(`/admin/settings/${group}`),
  updateSetting: (id: number, data: any) => fetchWithAuth(`/admin/settings/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  createSetting: (data: any) => fetchWithAuth('/admin/settings', { method: 'POST', body: JSON.stringify(data) }),
  bulkUpdateSettings: (settings: { id: number; value: string }[]) => 
    fetchWithAuth('/admin/settings/bulk', { method: 'PUT', body: JSON.stringify({ settings }) }),

  // Services Management
  getAdminServices: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/services${query ? `?${query}` : ''}`).then(extractArray);
  },
  createService: (data: any) => fetchWithAuth('/admin/services', { 
    method: 'POST', 
    body: data instanceof FormData ? data : JSON.stringify(data) 
  }),
  updateService: (id: number, data: any) => fetchWithAuth(`/admin/services/${id}`, { 
    method: 'PUT', 
    body: data instanceof FormData ? data : JSON.stringify(data) 
  }),
  deleteService: (id: number) => fetchWithAuth(`/admin/services/${id}`, { method: 'DELETE' }),

  // Order Management
  getOrders: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/orders${query ? `?${query}` : ''}`).then(extractArray);
  },
  getOrderApplications: (orderId: number) => fetchWithAuth(`/admin/orders/${orderId}/applications`),
  assignTeacher: (orderId: number, data: { teacher_id: number; reason?: string }) => 
    fetchWithAuth(`/admin/orders/${orderId}/assign`, { method: 'POST', body: JSON.stringify(data) }),
  updateOrderStatus: (orderId: number, data: { status: string; notes?: string }) => 
    fetchWithAuth(`/admin/orders/${orderId}/status`, { method: 'PUT', body: JSON.stringify(data) }),

  // Consultation Service
  getConsultations: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/consultations${query ? `?${query}` : ''}`).then(extractArray);
  },
  getConsultationDetails: (id: number) => fetchWithAuth(`/admin/consultations/${id}`),
  getConsultationTeachers: () => fetchWithAuth('/admin/consultations/teachers').then(extractArray),
  getConsultationStats: () => fetchWithAuth('/admin/consultations/stats').then(res => res.data || res),
  assignConsultationTeacher: (id: number, data: { teacher_id: number; admin_notes?: string }) =>
    fetchWithAuth(`/admin/consultations/${id}/assign-teacher`, { method: 'POST', body: JSON.stringify(data) }),
  updateConsultationStatus: (id: number, data: { status: string; admin_notes?: string }) =>
    fetchWithAuth(`/admin/consultations/${id}/status`, { method: 'PUT', body: JSON.stringify(data) }),
  getConsultationCategories: () => fetchWithAuth('/admin/consultation-categories').then(extractArray),
  createConsultationCategory: (data: any) => fetchWithAuth('/admin/consultation-categories', { method: 'POST', body: JSON.stringify(data) }),
  updateConsultationCategory: (id: number, data: any) => fetchWithAuth(`/admin/consultation-categories/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteConsultationCategory: (id: number) => fetchWithAuth(`/admin/consultation-categories/${id}`, { method: 'DELETE' }),

  // Revenue & Percentage
  getActivePercentage: () => fetchWithAuth('/admin/revenue/percentage'),
  getActivePercentages: () => fetchWithAuth('/admin/revenue/percentages'),
  getPercentageHistory: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/revenue/history${query ? `?${query}` : ''}`).then(extractArray);
  },
  updatePercentage: (data: { value: number; type: 'student_percentage' | 'teacher_percentage'; effective_date: string; description?: string }) =>
    fetchWithAuth('/admin/revenue/percentage', { method: 'POST', body: JSON.stringify(data) }),
  getRevenueAnalytics: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/revenue/analytics${query ? `?${query}` : ''}`);
  },
  getRevenueCalculator: (teacherRate: number, date?: string) => {
    const params = new URLSearchParams({ teacher_rate: String(teacherRate) });
    if (date) params.append('date', date);
    return fetchWithAuth(`/admin/revenue/calculate?${params.toString()}`);
  },

  // App Config Management
  getAppConfig: () => fetchWithAuth('/admin/app-config/settings'),
  updateAppVersion: (data: { platform: 'ios' | 'android'; version: string; force_update: boolean; release_notes?: string }) => 
    fetchWithAuth('/admin/app-config/version', { method: 'PUT', body: JSON.stringify(data) }),
  toggleMaintenanceMode: (data: { enabled: boolean; message?: string; estimated_end_time?: string }) => 
    fetchWithAuth('/admin/app-config/maintenance', { method: 'PUT', body: JSON.stringify(data) }),
  toggleSocialLogin: (data: { enabled: boolean }) => 
    fetchWithAuth('/admin/app-config/social-login', { method: 'PUT', body: JSON.stringify(data) }).then(res => {
      try {
        localStorage.setItem('social_login_enabled', JSON.stringify(data.enabled));
        window.dispatchEvent(new CustomEvent('app:social-login-changed', { detail: { enabled: data.enabled } }));
      } catch (e) {}
      return res;
    }),
    
  // Sessions Management
  getSessions: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/sessions${query ? `?${query}` : ''}`).then(extractArray);
  },
  exportSessions: (format: 'xlsx' | 'pdf', filters: any = {}) => {
    const query = new URLSearchParams({ ...filters, format }).toString();
    return fetchWithAuth(`/admin/sessions/export?${query}`, { headers: { 'X-Download': 'true' } });
  },
  updateSessionDate: (id: number, data: { session_date: string; start_time?: string; end_time?: string }) => 
    fetchWithAuth(`/admin/sessions/${id}/reschedule`, { method: 'PUT', body: JSON.stringify(data) }),
  getSessionDetails: (id: number) => fetchWithAuth(`/admin/sessions/${id}`).then(res => res.data ?? res),
  getUserSessions: (userId: number, role: 'teacher' | 'student') => 
    fetchWithAuth(`/admin/users/${userId}/sessions?role=${role}`).then(extractArray),

  // Terms & Conditions
  getTermsConditions: (filters: { status?: string; type?: string; include_deleted?: string } = {}) => {
    const query = new URLSearchParams(filters as any).toString();
    return fetchWithAuth(`/admin/terms-conditions${query ? `?${query}` : ''}`);
  },
  getTermsConditionById: (id: number) => fetchWithAuth(`/admin/terms-conditions/${id}`),
  createTermsCondition: (data: TermsConditionsPayload) =>
    fetchWithAuth('/admin/terms-conditions', { method: 'POST', body: JSON.stringify(data) }),
  updateTermsCondition: (id: number, data: Partial<TermsConditionsPayload>) =>
    fetchWithAuth(`/admin/terms-conditions/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteTermsCondition: (id: number) =>
    fetchWithAuth(`/admin/terms-conditions/${id}`, { method: 'DELETE' }),
  restoreTermsCondition: (id: number) =>
    fetchWithAuth(`/admin/terms-conditions/${id}/restore`, { method: 'POST' }),
  getLatestTermsByType: (type: string) =>
    fetchWithAuth(`/admin/terms-conditions/type/${type}`),
  getPackages: () => fetchWithAuth('/admin/packages').then(extractArray),
  createPackage: (data: any) => fetchWithAuth('/admin/packages', { method: 'POST', body: JSON.stringify(data) }),
  getPackageDetails: (id: number) => fetchWithAuth(`/admin/packages/${id}`),
  updatePackage: (id: number, data: any) => fetchWithAuth(`/admin/packages/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deletePackage: (id: number) => fetchWithAuth(`/admin/packages/${id}`, { method: 'DELETE' }),
  togglePackageActive: (id: number) => fetchWithAuth(`/admin/packages/${id}/toggle`, { method: 'PUT' }),

  // Teacher Marketing & Boost Plans (Admin)
  getTeacherMarketingPlans: () => fetchWithAuth('/admin/teacher-marketing-plans').then(res => res?.data ?? []),
  createTeacherMarketingPlan: (data: any) => fetchWithAuth('/admin/teacher-marketing-plans', { method: 'POST', body: JSON.stringify(data) }),
  updateTeacherMarketingPlan: (id: number, data: any) => fetchWithAuth(`/admin/teacher-marketing-plans/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteTeacherMarketingPlan: (id: number) => fetchWithAuth(`/admin/teacher-marketing-plans/${id}`, { method: 'DELETE' }),
  toggleTeacherMarketingPlan: (id: number) => fetchWithAuth(`/admin/teacher-marketing-plans/${id}/toggle`, { method: 'PUT' }),
  getTeacherMarketingSubscriptions: (params: any = {}) => {
    const q = new URLSearchParams(params).toString();
    return fetchWithAuth(`/admin/teacher-marketing-subscriptions${q ? `?${q}` : ''}`).then(res => res?.data ?? {});
  },
  getTeacherMarketingStats: () => fetchWithAuth('/admin/teacher-marketing/stats').then(res => res?.data ?? {}),

  // User Profile
  getUserFullProfile: (id: number) => fetchWithAuth(`/admin/users/${id}/profile`).then(res => res.data),

  // Payments Management
  getPayments: (filters: any = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/payments${query ? `?${query}` : ''}`).then(res => res.data?.data || res.data || []);
  },
  getPaymentDetails: (id: number) => fetchWithAuth(`/admin/payments/${id}`).then(res => res.data),
  reconcilePayment: (id: number) => fetchWithAuth(`/admin/payments/${id}/reconcile`, { method: 'POST' }),

  // API Analytics
  getApiAnalytics: (): Promise<{ data: ApiAnalyticsStats }> =>
    fetchWithAuth('/admin/analytics'),
  getApiAnalyticsRecords: (params: Record<string, string | number> = {}) => {
    const query = new URLSearchParams(params as any).toString();
    return fetchWithAuth(`/admin/analytics/records${query ? `?${query}` : ''}`);
  },

  // System Logs
  getSystemLogs: (params: Record<string, string | number> = {}) => {
    const query = new URLSearchParams(params as any).toString();
    return fetchWithAuth(`/admin/system-logs${query ? `?${query}` : ''}`);
  },
  getSystemLog: (id: number) => fetchWithAuth(`/admin/system-logs/${id}`),
  deleteSystemLog: (id: number) => fetchWithAuth(`/admin/system-logs/${id}`, { method: 'DELETE' }),
  clearSystemLogs: () => fetchWithAuth('/admin/system-logs', { method: 'DELETE' }),

  // Certificates
  getWithdrawalMethods: () => fetchWithAuth('/admin/withdrawal-methods').then(res => res.data || []),
  toggleWithdrawalMethod: (id: number) => fetchWithAuth(`/admin/withdrawal-methods/${id}/toggle`, { method: 'POST' }),

  getCertificates: (filters: any = {}) => {
    const params = Object.fromEntries(Object.entries(filters).filter(([_, v]) => v != null && v !== ''));
    const query = new URLSearchParams(params as any).toString();
    return fetchWithAuth(`/admin/certificates${query ? `?${query}` : ''}`).then(res => res.data?.data || res.data || []);
  },
  getCertificateDetails: (id: number) => fetchWithAuth(`/admin/certificates/${id}`).then(res => res.data),
  getEligibleStudents: () => fetchWithAuth('/admin/certificates/eligible').then(res => res.data?.data || res.data || []),
  issueCertificate: (data: { student_id: number; course_id?: number | null; booking_id: number; notes?: string }) =>
    fetchWithAuth('/admin/certificates/issue', { method: 'POST', body: JSON.stringify(data) }),
  revokeCertificate: (id: number) => fetchWithAuth(`/admin/certificates/${id}`, { method: 'DELETE' }),

  // Activity Records
  getActivityRecordsStats: () => fetchWithAuth('/admin/activity-records/stats'),
  getActivityRecordsGroupedStats: () => fetchWithAuth('/admin/activity-records/grouped-stats'),
  getActivityRecords: (params: Record<string, string | number> = {}) => {
    const query = new URLSearchParams(params as any).toString();
    return fetchWithAuth(`/admin/activity-records${query ? `?${query}` : ''}`);
  },
  getActivityRecord: (id: number) => fetchWithAuth(`/admin/activity-records/${id}`),
  createActivityRecord: (data: Record<string, any>) =>
    fetchWithAuth('/admin/activity-records', { method: 'POST', body: JSON.stringify(data) }),
  updateActivityRecord: (id: number, data: Record<string, any>) =>
    fetchWithAuth(`/admin/activity-records/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteActivityRecord: (id: number) => fetchWithAuth(`/admin/activity-records/${id}`, { method: 'DELETE' }),
  clearActivityRecords: () => fetchWithAuth('/admin/activity-records', { method: 'DELETE' }),

  // Instructions Management
  getInstructions: (filters: Record<string, string> = {}) => {
    const query = new URLSearchParams(filters).toString();
    return fetchWithAuth(`/admin/instructions${query ? `?${query}` : ''}`);
  },
  getInstruction: (id: number) => fetchWithAuth(`/admin/instructions/${id}`),
  createInstruction: (data: InstructionPayload) =>
    fetchWithAuth('/admin/instructions', { method: 'POST', body: JSON.stringify(data) }),
  updateInstruction: (id: number, data: Partial<InstructionPayload>) =>
    fetchWithAuth(`/admin/instructions/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteInstruction: (id: number) =>
    fetchWithAuth(`/admin/instructions/${id}`, { method: 'DELETE' }),
  toggleInstruction: (id: number) =>
    fetchWithAuth(`/admin/instructions/${id}/toggle`, { method: 'PUT' }),

  getIapProducts: () =>
    fetchWithAuth('/admin/iap/products').then(res => res.data || []),
  createIapProduct: (data: any) =>
    fetchWithAuth('/admin/iap/products', { method: 'POST', body: JSON.stringify(data) }),
  updateIapProduct: (id: number, data: any) =>
    fetchWithAuth(`/admin/iap/products/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  toggleIapProduct: (id: number) =>
    fetchWithAuth(`/admin/iap/products/${id}/toggle`, { method: 'PATCH' }),
  upsertIapStoreMapping: (productId: number, data: any) =>
    fetchWithAuth(`/admin/iap/products/${productId}/store-mappings`, { method: 'POST', body: JSON.stringify(data) }),
};

export const adsService = {
  getAds: (platform: 'web' | 'app' | 'both' = 'web') => fetchWithAuth(`/ads?platform=${platform}`).then(res => res.data.ads || []),
};

export const appConfigService = {
  getPublicAppConfig: async (): Promise<any> => {
    try {
      const response = await fetch(`${API_BASE_URL}/app-config?platform=web&version=1.0.0`);
      if (!response.ok) return null;
      const json = await response.json();
      return json?.data || json;
    } catch {
      return null;
    }
  },
};

export const settingsService = {
  // Get all settings
  getAll: () => fetchWithAuth('/settings'),
  
  // Get settings by group (e.g., 'app', 'contact')
  getByGroup: (group: string) => fetchWithAuth(`/settings/${group}`),
  
  // Update a single setting
  update: (id: number, data: { key: string; value: string; type?: string; group?: string; description?: string }) => 
    fetchWithAuth(`/settings/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  
  // Create a new setting
  create: (data: { key: string; value: string; type: string; group: string; description?: string }) => 
    fetchWithAuth('/settings', { method: 'POST', body: JSON.stringify(data) }),
  
  // Bulk update settings
  bulkUpdate: (settings: { id: number; value: string }[]) => 
    fetchWithAuth('/settings/bulk', { method: 'PUT', body: JSON.stringify({ settings }) }),
};

export const referenceService = {
  getServices: () => fetchWithAuth('/services').then(extractArray),
  getCategories: () => fetchWithAuth('/categories').then(extractArray),
  getBanks: () => fetchWithAuth('/banks').then(extractArray),
};

export const notificationService = {
  getAll: (): Promise<{ data: AppNotification[] }> =>
    fetchWithAuth('/notifications'),
  markAsRead: (id: number) =>
    fetchWithAuth(`/notifications/${id}/mark-as-read`, { method: 'POST' }),
  markAllAsRead: () =>
    fetchWithAuth('/notifications/mark-all-as-read', { method: 'POST' }),
  delete: (id: number) =>
    fetchWithAuth(`/notifications/${id}/delete`, { method: 'DELETE' }),
};

export const marketingAnnouncementService = {
  getActive: (params: { platform?: string; role?: string } = {}) => {
    const query = new URLSearchParams(params as any).toString();
    return fetchWithAuth(`/marketing-announcements/active${query ? `?${query}` : ''}`).then(res => res.data);
  },
  trackClick: (id: number) => fetchWithAuth(`/marketing-announcements/${id}/click`, { method: 'POST' }),
  trackView: (id: number) => fetchWithAuth(`/marketing-announcements/${id}/view`, { method: 'POST' }),
};

export const featuredTeacherService = {
  getBanners: (limit = 10): Promise<{ count: number; banners: any[] }> =>
    fetch(`${API_BASE_URL}/featured-teachers/banners?limit=${limit}`)
      .then(res => res.json())
      .then(res => res.data || { count: 0, banners: [] })
      .catch(() => ({ count: 0, banners: [] })),
  recordClick: (subscriptionId: number) =>
    fetch(`${API_BASE_URL}/featured-teachers/${subscriptionId}/click`, { method: 'POST' }).catch(() => {}),
};

export const takafulService = {
  getMyStatus: (): Promise<{ status: boolean; data: any }> =>
    fetchWithAuth('/student/takaful-requests/me'),
  submitRequest: (formData: FormData): Promise<{ status: boolean; message: string; data: any }> =>
    fetchWithAuth('/student/takaful-requests', {
      method: 'POST',
      body: formData,
    }),
  adminGetAll: (params?: { status?: string; search?: string; page?: number; per_page?: number }): Promise<any> => {
    const cleanParams: Record<string, string> = {};
    if (params) {
      Object.entries(params).forEach(([key, val]) => {
        if (val !== undefined && val !== null && val !== '' && val !== 'undefined') {
          cleanParams[key] = String(val);
        }
      });
    }
    const query = new URLSearchParams(cleanParams).toString();
    return fetchWithAuth(`/admin/takaful-requests${query ? `?${query}` : ''}`);
  },
  adminUpdateStatus: (id: number, data: { status: string; rejection_reason?: string }): Promise<any> =>
    fetchWithAuth(`/admin/takaful-requests/${id}/status`, {
      method: 'PATCH',
      body: JSON.stringify(data),
    }),
  adminDelete: (id: number): Promise<any> =>
    fetchWithAuth(`/admin/takaful-requests/${id}`, {
      method: 'DELETE',
    }),
};

export const getStorageUrl = (path: string | null | undefined) => {
  if (!path || typeof path !== 'string') return '';
  const trimmed = path.trim();
  if (!trimmed) return '';
  const baseUrl = API_BASE_URL.replace(/\/api\/?$/, '') || window.location.origin;
  if (trimmed.includes('/storage/')) {
    const afterStorage = trimmed.split('/storage/')[1];
    return `${baseUrl}/storage/${afterStorage}`;
  }
  if (trimmed.startsWith('http')) return trimmed;
  return `${baseUrl}/storage/${trimmed.replace(/^\//, '')}`;
};
