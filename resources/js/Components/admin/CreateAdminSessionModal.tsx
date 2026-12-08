import React, { useEffect, useRef, useState } from 'react';
import { X, Loader2, Calendar, Clock, User, BookOpen, DollarSign, FileText, Plus, ChevronDown, Search, Check, CheckCircle } from 'lucide-react';
import { useLanguage } from '../../Contexts/LanguageContext';
import { adminService } from '../../Services/api';

interface UserOption {
    id: number;
    first_name?: string;
    last_name?: string;
    name?: string;
    email?: string;
    phone_number?: string;
}

interface TeacherOfferings {
    teacher: {
        id: number;
        name: string;
        hourly_rate?: number;
    };
    services: Array<{ id: number; key_name?: string; name_en?: string; name_ar?: string }>;
    subjects: Array<{
        id: number;
        name_en?: string;
        name_ar?: string;
        service_id?: number;
        class_name?: string;
        education_level_name?: string;
    }>;
    languages: Array<{ id: number; name_en?: string; name_ar?: string }>;
    abilities: Array<{ id: number; name_en?: string; name_ar?: string }>;
    available_times?: Array<{
        id: number;
        day_number: number;
        day_ar?: string;
        day_en?: string;
        times: Array<{
            id: number;
            is_booked?: boolean;
            is_available?: boolean;
            time: string;
            start_time: string;
            end_time: string;
            viewer_start_time?: string;
            viewer_end_time?: string;
            duration?: number;
            session_date?: string | null;
            viewer_session_date?: string | null;
            can_book?: boolean;
            reason?: string | null;
            reason_ar?: string | null;
        }>;
    }>;
}

interface CreateAdminSessionModalProps {
    isOpen: boolean;
    onClose: () => void;
    onCreated: () => void;
}

const formatUserName = (u: UserOption) => {
    const full = `${u.first_name ?? ''} ${u.last_name ?? ''}`.trim();
    return full || u.name || u.email || `#${u.id}`;
};

interface SearchableUserSelectProps {
    value: number | '';
    selectedUser?: UserOption | null;
    options: UserOption[];
    search: string;
    onSearchChange: (val: string) => void;
    onChange: (user: UserOption | null) => void;
    loading: boolean;
    placeholder: string;
    searchPlaceholder: string;
    emptyText: string;
    loadingText: string;
}

const SearchableUserSelect: React.FC<SearchableUserSelectProps> = ({
    value,
    selectedUser,
    options,
    search,
    onSearchChange,
    onChange,
    loading,
    placeholder,
    searchPlaceholder,
    emptyText,
    loadingText,
}) => {
    const [open, setOpen] = useState(false);
    const containerRef = useRef<HTMLDivElement>(null);
    const inputRef = useRef<HTMLInputElement>(null);

    useEffect(() => {
        const handleClickOutside = (e: MouseEvent) => {
            if (containerRef.current && !containerRef.current.contains(e.target as Node)) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    useEffect(() => {
        if (open) {
            setTimeout(() => inputRef.current?.focus(), 0);
        }
    }, [open]);

    const currentOption = selectedUser || options.find((o) => o.id === value) || null;
    const displayLabel = currentOption
        ? `${formatUserName(currentOption)}${currentOption.email ? ` (${currentOption.email})` : ''}`
        : '';

    return (
        <div ref={containerRef} className="relative">
            <button
                type="button"
                onClick={() => setOpen((prev) => !prev)}
                className="w-full px-3 py-2 rounded-lg border border-[var(--border)] text-sm bg-white focus:outline-none focus:border-primary flex items-center justify-between gap-2 text-start"
            >
                <span className={`truncate ${displayLabel ? 'text-[var(--text-main)]' : 'text-[var(--text-muted)]'}`}>
                    {displayLabel || placeholder}
                </span>
                <ChevronDown size={16} className={`shrink-0 text-[var(--text-muted)] transition-transform ${open ? 'rotate-180' : ''}`} />
            </button>

            {open && (
                <div className="absolute z-50 mt-1 w-full bg-white border border-[var(--border)] rounded-lg shadow-lg overflow-hidden">
                    <div className="p-2 border-b border-[var(--border)] bg-[var(--light-bg)] flex items-center gap-2">
                        <Search size={14} className="text-[var(--text-muted)] shrink-0" />
                        <input
                            ref={inputRef}
                            type="text"
                            value={search}
                            onChange={(e) => onSearchChange(e.target.value)}
                            placeholder={searchPlaceholder}
                            className="w-full bg-transparent text-sm focus:outline-none text-[var(--text-main)]"
                        />
                        {search && (
                            <button
                                type="button"
                                onClick={() => onSearchChange('')}
                                className="text-[var(--text-muted)] hover:text-navy"
                            >
                                <X size={14} />
                            </button>
                        )}
                    </div>

                    <div className="max-h-52 overflow-y-auto divide-y divide-[var(--border)]/50">
                        {loading ? (
                            <div className="p-3 text-xs text-[var(--text-muted)] flex items-center justify-center gap-2">
                                <Loader2 size={14} className="animate-spin text-primary" />
                                {loadingText}
                            </div>
                        ) : options.length === 0 ? (
                            <div className="p-3 text-xs text-[var(--text-muted)] text-center">
                                {emptyText}
                            </div>
                        ) : (
                            options.map((item) => {
                                const isSelected = item.id === value;
                                return (
                                    <button
                                        key={item.id}
                                        type="button"
                                        onClick={() => {
                                            onChange(item);
                                            setOpen(false);
                                        }}
                                        className={`w-full px-3 py-2 text-start text-sm flex items-center justify-between gap-2 hover:bg-[var(--light-bg)] transition-colors ${
                                            isSelected ? 'bg-primary/5 text-primary font-semibold' : 'text-[var(--text-main)]'
                                        }`}
                                    >
                                        <div className="truncate">
                                            <div className="truncate">{formatUserName(item)}</div>
                                            {item.email && (
                                                <div className="text-xs text-[var(--text-muted)] truncate">{item.email}</div>
                                            )}
                                        </div>
                                        {isSelected && <Check size={14} className="text-primary shrink-0" />}
                                    </button>
                                );
                            })
                        )}
                    </div>
                </div>
            )}
        </div>
    );
};

export const CreateAdminSessionModal: React.FC<CreateAdminSessionModalProps> = ({
    isOpen,
    onClose,
    onCreated,
}) => {
    const { language, direction } = useLanguage();
    const isAr = language === 'ar';

    const [teacherSearch, setTeacherSearch] = useState('');
    const [studentSearch, setStudentSearch] = useState('');
    const [teachers, setTeachers] = useState<UserOption[]>([]);
    const [students, setStudents] = useState<UserOption[]>([]);
    const [loadingTeachers, setLoadingTeachers] = useState(false);
    const [loadingStudents, setLoadingStudents] = useState(false);

    const [teacherId, setTeacherId] = useState<number | ''>('');
    const [studentId, setStudentId] = useState<number | ''>('');
    const [selectedTeacher, setSelectedTeacher] = useState<UserOption | null>(null);
    const [selectedStudent, setSelectedStudent] = useState<UserOption | null>(null);
    const [offerings, setOfferings] = useState<TeacherOfferings | null>(null);
    const [loadingOfferings, setLoadingOfferings] = useState(false);

    const [serviceId, setServiceId] = useState<number | ''>('');
    const [subjectId, setSubjectId] = useState<number | ''>('');
    const [languageId, setLanguageId] = useState<number | ''>('');
    const [abilityId, setAbilityId] = useState<number | ''>('');

    const [timeMode, setTimeMode] = useState<'custom' | 'schedule'>('custom');
    const [selectedSlotId, setSelectedSlotId] = useState<number | ''>('');
    const [loadingSlotId, setLoadingSlotId] = useState<number | null>(null);
    const [slotDates, setSlotDates] = useState<Record<number, string>>({});

    const [sessionDate, setSessionDate] = useState('');
    const [startTime, setStartTime] = useState('');
    const [endTime, setEndTime] = useState('');
    const [sessionTitle, setSessionTitle] = useState('');
    const [price, setPrice] = useState('');
    const [adminNotes, setAdminNotes] = useState('');

    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (!isOpen) return;
        const timer = setTimeout(async () => {
            setLoadingTeachers(true);
            try {
                const res = await adminService.getUsers({
                    role_id: 3,
                    per_page: 50,
                    ...(teacherSearch.trim() ? { search: teacherSearch.trim() } : {}),
                });
                setTeachers(Array.isArray(res?.items) ? res.items : []);
            } catch {
                setTeachers([]);
            } finally {
                setLoadingTeachers(false);
            }
        }, 250);
        return () => clearTimeout(timer);
    }, [isOpen, teacherSearch]);

    useEffect(() => {
        if (!isOpen) return;
        const timer = setTimeout(async () => {
            setLoadingStudents(true);
            try {
                const res = await adminService.getUsers({
                    role_id: 4,
                    per_page: 50,
                    ...(studentSearch.trim() ? { search: studentSearch.trim() } : {}),
                });
                setStudents(Array.isArray(res?.items) ? res.items : []);
            } catch {
                setStudents([]);
            } finally {
                setLoadingStudents(false);
            }
        }, 250);
        return () => clearTimeout(timer);
    }, [isOpen, studentSearch]);

    useEffect(() => {
        setSelectedSlotId('');
        setSlotDates({});
        setLoadingSlotId(null);
        if (timeMode === 'schedule') {
            setSessionDate('');
            setStartTime('');
            setEndTime('');
        }
        if (!teacherId) {
            setOfferings(null);
            setServiceId('');
            setSubjectId('');
            setLanguageId('');
            setAbilityId('');
            return;
        }
        let cancelled = false;
        setLoadingOfferings(true);
        adminService
            .getTeacherOfferings(Number(teacherId), studentId ? Number(studentId) : undefined)
            .then((data) => {
                if (cancelled) return;
                setOfferings(data);
                const initialDates: Record<number, string> = {};
                (data?.available_times ?? []).forEach((dayData: any) => {
                    (dayData?.times ?? []).forEach((s: any) => {
                        const displayDate = s?.viewer_session_date || s?.session_date;
                        if (s?.id && displayDate) {
                            initialDates[s.id] = displayDate;
                        }
                    });
                });
                setSlotDates(initialDates);
                const firstService = data?.services?.[0]?.id ?? '';
                setServiceId(firstService);
                setSubjectId('');
                setLanguageId('');
                setAbilityId('');
                if (data?.teacher?.hourly_rate && !price) {
                    setPrice(String(data.teacher.hourly_rate));
                }
            })
            .catch(() => {
                if (!cancelled) setOfferings(null);
            })
            .finally(() => {
                if (!cancelled) setLoadingOfferings(false);
            });
        return () => {
            cancelled = true;
        };
    }, [teacherId]);

    const resetForm = () => {
        setTeacherSearch('');
        setStudentSearch('');
        setTeacherId('');
        setStudentId('');
        setSelectedTeacher(null);
        setSelectedStudent(null);
        setOfferings(null);
        setServiceId('');
        setSubjectId('');
        setLanguageId('');
        setAbilityId('');
        setTimeMode('custom');
        setSelectedSlotId('');
        setLoadingSlotId(null);
        setSlotDates({});
        setSessionDate('');
        setStartTime('');
        setEndTime('');
        setSessionTitle('');
        setPrice('');
        setAdminNotes('');
        setError(null);
    };

    const handleClose = () => {
        if (submitting) return;
        resetForm();
        onClose();
    };

    const selectedServiceObj = (offerings?.services ?? []).find((s) => Number(s.id) === Number(serviceId));
    const selectedServiceKey = (selectedServiceObj?.key_name ?? '').toLowerCase();
    const isLanguageService = selectedServiceObj
        ? selectedServiceKey.includes('lang') || Number(selectedServiceObj.id) === 2
        : (offerings?.subjects?.length ?? 0) === 0 && (offerings?.languages?.length ?? 0) > 0;
    const isAbilityService = selectedServiceObj
        ? selectedServiceKey.includes('abilit') || Number(selectedServiceObj.id) === 6
        : (offerings?.subjects?.length ?? 0) === 0 &&
          (offerings?.languages?.length ?? 0) === 0 &&
          (offerings?.abilities?.length ?? 0) > 0;

    const filteredSubjects = (offerings?.subjects ?? []).filter((s) =>
        serviceId && s.service_id ? Number(s.service_id) === Number(serviceId) : true
    );

    const selectTimeSlot = async (slot: {
        id: number;
        start_time: string;
        end_time: string;
        viewer_session_date?: string | null;
    }) => {
        if (selectedSlotId === slot.id) {
            setSelectedSlotId('');
            setSessionDate('');
            setStartTime('');
            setEndTime('');
            return;
        }

        setLoadingSlotId(slot.id);
        setError(null);
        try {
            const response: any = await adminService.getTimeslotSessionDate(
                slot.id,
                studentId ? Number(studentId) : undefined
            );
            const info = response?.data ?? response;
            if (response?.success === false || info?.can_book === false) {
                const reason = isAr ? info?.reason_ar || info?.reason : info?.reason || info?.reason_ar;
                setError(reason || (isAr ? 'الموعد المحدد غير متاح' : 'Selected slot is not available'));
                return;
            }
            const resolvedDate =
                info?.session_date ||
                info?.upcoming_sessions?.[0]?.session_date ||
                info?.formatted_date ||
                '';
            const resolvedStart = String(info?.start_time || slot.start_time || '').slice(0, 5);
            const resolvedEnd = String(info?.end_time || slot.end_time || '').slice(0, 5);

            const displayDate = slot.viewer_session_date || info?.formatted_date || resolvedDate;
            if (displayDate) {
                setSlotDates((prev) => ({ ...prev, [slot.id]: displayDate }));
            }
            setSelectedSlotId(slot.id);
            setSessionDate(resolvedDate);
            setStartTime(resolvedStart);
            setEndTime(resolvedEnd);
        } catch (err: any) {
            setError(
                err?.message ||
                    (isAr ? 'تعذر التحقق من تاريخ الموعد المتاح.' : 'Failed to resolve available slot date.')
            );
        } finally {
            setLoadingSlotId(null);
        }
    };

    useEffect(() => {
        if (timeMode !== 'schedule' || !selectedSlotId) return;
        let cancelled = false;
        setLoadingSlotId(Number(selectedSlotId));
        adminService
            .getTimeslotSessionDate(Number(selectedSlotId), studentId ? Number(studentId) : undefined)
            .then((response: any) => {
                if (cancelled) return;
                const info = response?.data ?? response;
                if (response?.success === false || info?.can_book === false) {
                    const reason = isAr ? info?.reason_ar || info?.reason : info?.reason || info?.reason_ar;
                    setError(reason || (isAr ? 'الموعد المحدد غير متاح' : 'Selected slot is not available'));
                    setSelectedSlotId('');
                    setSessionDate('');
                    setStartTime('');
                    setEndTime('');
                    return;
                }
                const resolvedDate =
                    info?.session_date ||
                    info?.upcoming_sessions?.[0]?.session_date ||
                    info?.formatted_date ||
                    '';
                const displayDate = info?.formatted_date || resolvedDate;
                if (displayDate) {
                    setSlotDates((prev) => ({ ...prev, [Number(selectedSlotId)]: displayDate }));
                }
                if (resolvedDate) {
                    setSessionDate(resolvedDate);
                }
            })
            .catch(() => {})
            .finally(() => {
                if (!cancelled) setLoadingSlotId(null);
            });
        return () => {
            cancelled = true;
        };
    }, [studentId]);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setError(null);

        if (timeMode === 'schedule' && !selectedSlotId) {
            setError(
                isAr
                    ? 'يرجى اختيار موعد من جدول الأوقات المتاحة للمعلم.'
                    : 'Please select a slot from the teacher schedule.'
            );
            return;
        }

        if (!teacherId || !studentId || !sessionDate || !startTime || !endTime) {
            setError(
                isAr
                    ? 'يرجى تحديد المعلم والطالب والتاريخ ووقت البداية والنهاية.'
                    : 'Please select teacher, student, date, start time, and end time.'
            );
            return;
        }

        if (endTime <= startTime) {
            setError(
                isAr
                    ? 'وقت النهاية يجب أن يكون بعد وقت البداية.'
                    : 'End time must be after start time.'
            );
            return;
        }

        setSubmitting(true);
        try {
            const payload: Record<string, any> = {
                teacher_id: Number(teacherId),
                student_id: Number(studentId),
                session_date: sessionDate,
                start_time: startTime.length === 5 ? `${startTime}:00` : startTime,
                end_time: endTime.length === 5 ? `${endTime}:00` : endTime,
            };

            if (timeMode === 'schedule' && selectedSlotId) {
                payload.availability_slot_id = Number(selectedSlotId);
            }
            if (sessionTitle.trim()) payload.session_title = sessionTitle.trim();
            if (serviceId) payload.service_id = Number(serviceId);
            if (subjectId) payload.subject_id = Number(subjectId);
            if (languageId) payload.language_id = Number(languageId);
            if (abilityId) payload.ability_id = Number(abilityId);
            if (price !== '') payload.price = Number(price);
            if (adminNotes.trim()) payload.admin_notes = adminNotes.trim();

            await adminService.createSession(payload as any);
            resetForm();
            onCreated();
            onClose();
        } catch (err: any) {
            setError(
                err?.message ||
                    (isAr ? 'حدث خطأ أثناء إنشاء الحصة.' : 'Failed to create session.')
            );
        } finally {
            setSubmitting(false);
        }
    };

    if (!isOpen) return null;

    return (
        <div
            className="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4"
            dir={direction}
        >
            <div className="bg-white rounded-[var(--radius-lg)] shadow-xl max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden animate-fade-in">
                <div className="px-6 py-4 border-b border-[var(--border)] flex justify-between items-center bg-[var(--light-bg)]">
                    <h3 className="font-bold text-lg text-navy flex items-center gap-2">
                        <Plus size={20} className="text-primary" />
                        {isAr ? 'حجز وإنشاء حصة جديدة (الأدمن)' : 'Book & Create New Session (Admin)'}
                    </h3>
                    <button
                        type="button"
                        onClick={handleClose}
                        className="text-[var(--text-muted)] hover:text-navy p-1 rounded-lg"
                    >
                        <X size={20} />
                    </button>
                </div>

                <form onSubmit={handleSubmit} className="p-6 overflow-y-auto space-y-5 flex-1">
                    {error && (
                        <div className="p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm font-medium">
                            {error}
                        </div>
                    )}

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div className="space-y-1.5">
                            <label className="text-xs font-bold text-[var(--text-muted)] flex items-center gap-1.5">
                                <User size={14} className="text-primary" />
                                {isAr ? 'المعلم *' : 'Teacher *'}
                            </label>
                            <SearchableUserSelect
                                value={teacherId}
                                selectedUser={selectedTeacher}
                                options={teachers}
                                search={teacherSearch}
                                onSearchChange={setTeacherSearch}
                                onChange={(user) => {
                                    setTeacherId(user ? user.id : '');
                                    setSelectedTeacher(user);
                                }}
                                loading={loadingTeachers}
                                placeholder={isAr ? '-- اختر المعلم --' : '-- Select Teacher --'}
                                searchPlaceholder={isAr ? 'ابحث باسم أو بريد المعلم...' : 'Search teacher...'}
                                emptyText={isAr ? 'لا توجد نتائج مطابقة' : 'No matching teachers'}
                                loadingText={isAr ? 'جاري التحميل...' : 'Loading...'}
                            />
                        </div>

                        <div className="space-y-1.5">
                            <label className="text-xs font-bold text-[var(--text-muted)] flex items-center gap-1.5">
                                <User size={14} className="text-secondary" />
                                {isAr ? 'الطالب *' : 'Student *'}
                            </label>
                            <SearchableUserSelect
                                value={studentId}
                                selectedUser={selectedStudent}
                                options={students}
                                search={studentSearch}
                                onSearchChange={setStudentSearch}
                                onChange={(user) => {
                                    setStudentId(user ? user.id : '');
                                    setSelectedStudent(user);
                                }}
                                loading={loadingStudents}
                                placeholder={isAr ? '-- اختر الطالب --' : '-- Select Student --'}
                                searchPlaceholder={isAr ? 'ابحث باسم أو بريد الطالب...' : 'Search student...'}
                                emptyText={isAr ? 'لا توجد نتائج مطابقة' : 'No matching students'}
                                loadingText={isAr ? 'جاري التحميل...' : 'Loading...'}
                            />
                        </div>
                    </div>

                    {teacherId && (
                        <div className="p-4 rounded-[var(--radius-md)] bg-[var(--light-bg)] border border-[var(--border)] space-y-3">
                            {(offerings?.services?.length ?? 0) > 1 && (
                                <div className="flex gap-2 p-1 bg-black/5 rounded-xl">
                                    {offerings!.services.map((srv) => {
                                        const isSelected = Number(serviceId) === Number(srv.id);
                                        const name = isAr ? srv.name_ar || srv.name_en : srv.name_en || srv.name_ar;
                                        return (
                                            <button
                                                key={srv.id}
                                                type="button"
                                                onClick={() => {
                                                    setServiceId(srv.id);
                                                    setSubjectId('');
                                                    setLanguageId('');
                                                    setAbilityId('');
                                                }}
                                                className={`flex-1 py-2 text-xs font-bold rounded-lg transition-all ${
                                                    isSelected
                                                        ? 'bg-white text-primary shadow-sm'
                                                        : 'text-[var(--text-muted)] hover:text-[var(--text-main)]'
                                                }`}
                                            >
                                                {name}
                                            </button>
                                        );
                                    })}
                                </div>
                            )}

                            <div className="flex items-center justify-between">
                                <h4 className="font-semibold text-sm text-[var(--text-main)] flex items-center gap-2">
                                    <BookOpen size={16} className="text-primary" />
                                    {isLanguageService
                                        ? isAr
                                            ? 'اختر اللغة'
                                            : 'Select Language'
                                        : isAbilityService
                                        ? isAr
                                            ? 'اختر القدرات'
                                            : 'Select Ability'
                                        : isAr
                                        ? 'اختر المادة'
                                        : 'Select Subject'}
                                </h4>
                                {loadingOfferings && <Loader2 size={14} className="animate-spin text-primary" />}
                            </div>

                            {loadingOfferings ? (
                                <div className="py-6 flex justify-center">
                                    <Loader2 size={20} className="animate-spin text-primary" />
                                </div>
                            ) : isLanguageService ? (
                                (offerings?.languages?.length ?? 0) === 0 ? (
                                    <p className="text-[var(--text-muted)] text-sm py-4 text-center">
                                        {isAr ? 'لا توجد لغات متاحة' : 'No languages available'}
                                    </p>
                                ) : (
                                    <div className="space-y-2 max-h-56 overflow-y-auto pr-1">
                                        {offerings!.languages.map((lang) => {
                                            const isSelected = Number(languageId) === Number(lang.id);
                                            const name = isAr ? lang.name_ar || lang.name_en : lang.name_en || lang.name_ar;
                                            return (
                                                <button
                                                    key={lang.id}
                                                    type="button"
                                                    onClick={() => setLanguageId(isSelected ? '' : lang.id)}
                                                    className={`w-full text-start p-3.5 rounded-xl border transition-all flex items-center justify-between ${
                                                        isSelected
                                                            ? 'bg-primary/10 border-primary shadow-sm'
                                                            : 'bg-white hover:bg-white/80 border-[var(--border)]'
                                                    }`}
                                                >
                                                    <span className="font-semibold text-sm text-[var(--text-main)]">{name}</span>
                                                    {isSelected && <CheckCircle size={18} className="text-primary shrink-0" />}
                                                </button>
                                            );
                                        })}
                                    </div>
                                )
                            ) : isAbilityService ? (
                                (offerings?.abilities?.length ?? 0) === 0 ? (
                                    <p className="text-[var(--text-muted)] text-sm py-4 text-center">
                                        {isAr ? 'لا توجد قدرات متاحة لهذا المعلم' : 'No abilities available for this teacher'}
                                    </p>
                                ) : (
                                    <div className="space-y-2 max-h-56 overflow-y-auto pr-1">
                                        {offerings!.abilities.map((ab) => {
                                            const isSelected = Number(abilityId) === Number(ab.id);
                                            const name = isAr ? ab.name_ar || ab.name_en : ab.name_en || ab.name_ar;
                                            return (
                                                <button
                                                    key={ab.id}
                                                    type="button"
                                                    onClick={() => setAbilityId(isSelected ? '' : ab.id)}
                                                    className={`w-full text-start p-3.5 rounded-xl border transition-all flex items-center justify-between ${
                                                        isSelected
                                                            ? 'bg-primary/10 border-primary shadow-sm'
                                                            : 'bg-white hover:bg-white/80 border-[var(--border)]'
                                                    }`}
                                                >
                                                    <span className="font-semibold text-sm text-[var(--text-main)]">{name}</span>
                                                    {isSelected && <CheckCircle size={18} className="text-primary shrink-0" />}
                                                </button>
                                            );
                                        })}
                                    </div>
                                )
                            ) : filteredSubjects.length === 0 ? (
                                <p className="text-[var(--text-muted)] text-sm py-4 text-center">
                                    {isAr ? 'لا توجد مواد متاحة' : 'No subjects available'}
                                </p>
                            ) : (
                                <div className="space-y-2 max-h-56 overflow-y-auto pr-1">
                                    {filteredSubjects.map((subj) => {
                                        const isSelected = Number(subjectId) === Number(subj.id);
                                        const title = (isAr ? subj.name_ar || subj.name_en : subj.name_en || subj.name_ar) || (isAr ? 'مادة دراسية' : 'Subject');
                                        const subMeta = [subj.education_level_name, subj.class_name].filter(Boolean).join(' - ');
                                        return (
                                            <button
                                                key={subj.id}
                                                type="button"
                                                onClick={() => setSubjectId(isSelected ? '' : subj.id)}
                                                className={`w-full text-start p-3.5 rounded-xl border transition-all flex items-center justify-between ${
                                                    isSelected
                                                        ? 'bg-primary/10 border-primary shadow-sm'
                                                        : 'bg-white hover:bg-white/80 border-[var(--border)]'
                                                }`}
                                            >
                                                <div className="flex-1 min-w-0">
                                                    <p className="font-semibold text-sm text-[var(--text-main)]">{title}</p>
                                                    {subMeta && (
                                                        <p className="text-xs text-[var(--text-muted)] mt-1">{subMeta}</p>
                                                    )}
                                                </div>
                                                {isSelected && <CheckCircle size={18} className="text-primary shrink-0" />}
                                            </button>
                                        );
                                    })}
                                </div>
                            )}
                        </div>
                    )}

                    <div className="space-y-3">
                        <div className="flex items-center justify-between gap-3 flex-wrap">
                            <span className="text-xs font-bold text-[var(--text-muted)] flex items-center gap-1.5">
                                <Clock size={14} className="text-primary" />
                                {isAr ? 'تحديد موعد الحصة *' : 'Session Schedule *'}
                            </span>
                            <div className="inline-flex p-1 rounded-xl bg-[var(--light-bg)] border border-[var(--border)]">
                                <button
                                    type="button"
                                    onClick={() => {
                                        setTimeMode('custom');
                                        setSelectedSlotId('');
                                        setError(null);
                                    }}
                                    className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-all ${
                                        timeMode === 'custom'
                                            ? 'bg-white text-primary shadow-sm'
                                            : 'text-[var(--text-muted)] hover:text-[var(--text-main)]'
                                    }`}
                                >
                                    {isAr ? 'وقت مخصص' : 'Custom Time'}
                                </button>
                                <button
                                    type="button"
                                    onClick={() => {
                                        setTimeMode('schedule');
                                        setSelectedSlotId('');
                                        setSessionDate('');
                                        setStartTime('');
                                        setEndTime('');
                                        setError(null);
                                    }}
                                    className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-all ${
                                        timeMode === 'schedule'
                                            ? 'bg-white text-primary shadow-sm'
                                            : 'text-[var(--text-muted)] hover:text-[var(--text-main)]'
                                    }`}
                                >
                                    {isAr ? 'من جدول المعلم' : 'Teacher Schedule'}
                                </button>
                            </div>
                        </div>

                        {timeMode === 'custom' ? (
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label className="text-xs font-bold text-[var(--text-muted)] mb-1 flex items-center gap-1.5">
                                        <Calendar size={14} className="text-primary" />
                                        {isAr ? 'تاريخ الحصة *' : 'Session Date *'}
                                    </label>
                                    <input
                                        type="date"
                                        value={sessionDate}
                                        onChange={(e) => setSessionDate(e.target.value)}
                                        required
                                        className="w-full px-3 py-2 rounded-lg border border-[var(--border)] text-sm focus:outline-none focus:border-primary"
                                    />
                                </div>
                                <div>
                                    <label className="text-xs font-bold text-[var(--text-muted)] mb-1 flex items-center gap-1.5">
                                        <Clock size={14} className="text-primary" />
                                        {isAr ? 'وقت البداية *' : 'Start Time *'}
                                    </label>
                                    <input
                                        type="time"
                                        value={startTime}
                                        onChange={(e) => setStartTime(e.target.value)}
                                        required
                                        className="w-full px-3 py-2 rounded-lg border border-[var(--border)] text-sm focus:outline-none focus:border-primary"
                                    />
                                </div>
                                <div>
                                    <label className="text-xs font-bold text-[var(--text-muted)] mb-1 flex items-center gap-1.5">
                                        <Clock size={14} className="text-primary" />
                                        {isAr ? 'وقت النهاية *' : 'End Time *'}
                                    </label>
                                    <input
                                        type="time"
                                        value={endTime}
                                        onChange={(e) => setEndTime(e.target.value)}
                                        required
                                        className="w-full px-3 py-2 rounded-lg border border-[var(--border)] text-sm focus:outline-none focus:border-primary"
                                    />
                                </div>
                            </div>
                        ) : (
                            <div className="p-4 rounded-[var(--radius-md)] bg-[var(--light-bg)] border border-[var(--border)] space-y-3">
                                {!teacherId ? (
                                    <p className="text-xs text-[var(--text-muted)] text-center py-4">
                                        {isAr
                                            ? 'يرجى اختيار المعلم أولاً لعرض الأوقات المتاحة في جدوله.'
                                            : 'Please select a teacher first to view available schedule slots.'}
                                    </p>
                                ) : loadingOfferings ? (
                                    <div className="py-6 flex justify-center">
                                        <Loader2 size={20} className="animate-spin text-primary" />
                                    </div>
                                ) : (() => {
                                    const validDays = (offerings?.available_times ?? []).filter((dayData) =>
                                        (dayData.times ?? []).some(
                                            (s) => s.id > 0 && !s.is_booked && s.is_available !== false
                                        )
                                    );
                                    if (validDays.length === 0) {
                                        return (
                                            <p className="text-xs text-[var(--text-muted)] text-center py-4">
                                                {isAr
                                                    ? 'لا توجد مواعيد متاحة في جدول هذا المعلم.'
                                                    : 'No available time slots in this teacher schedule.'}
                                            </p>
                                        );
                                    }
                                    return (
                                        <div className="space-y-3 max-h-64 overflow-y-auto pr-1">
                                            {validDays.map((dayData) => {
                                                const dayTitle = isAr
                                                    ? dayData.day_ar || dayData.day_en || ''
                                                    : dayData.day_en || dayData.day_ar || '';
                                                const times = (dayData.times ?? []).filter(
                                                    (s) => s.id > 0 && !s.is_booked && s.is_available !== false
                                                );
                                                return (
                                                    <div
                                                        key={dayData.id}
                                                        className="bg-white rounded-xl p-3 border border-[var(--border)] space-y-2.5"
                                                    >
                                                        <div className="text-start">
                                                            <span className="inline-block px-2.5 py-1 rounded-lg bg-[#A6D388] text-[#144D25] text-xs font-bold">
                                                                {dayTitle}
                                                            </span>
                                                        </div>
                                                        <div className="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                                            {times.map((slot) => {
                                                                const isSelected = Number(selectedSlotId) === Number(slot.id);
                                                                const isLoading = loadingSlotId === slot.id;
                                                                const resolvedDate = slotDates[slot.id] || slot.viewer_session_date || slot.session_date || '';
                                                                const isDisabled = isLoading || slot.can_book === false;
                                                                return (
                                                                    <button
                                                                        key={slot.id}
                                                                        type="button"
                                                                        disabled={isDisabled}
                                                                        onClick={() => selectTimeSlot(slot)}
                                                                        title={slot.can_book === false ? (isAr ? slot.reason_ar || slot.reason || '' : slot.reason || slot.reason_ar || '') : undefined}
                                                                        className={`py-2 px-2.5 rounded-xl text-center transition-all flex flex-col items-center justify-center min-h-[54px] ${
                                                                            slot.can_book === false
                                                                                ? 'bg-gray-100 text-gray-400 border border-gray-200 opacity-60 cursor-not-allowed'
                                                                                : isSelected
                                                                                ? 'bg-[#1B3A6B] text-white shadow-md border-2 border-[#1B3A6B]'
                                                                                : 'bg-white text-[#1B3A6B] hover:border-[#1B3A6B] border border-gray-200'
                                                                        }`}
                                                                    >
                                                                        <div className="flex items-center gap-1.5">
                                                                            {isLoading && (
                                                                                <Loader2 size={12} className="animate-spin text-current" />
                                                                            )}
                                                                            <span className="text-xs font-bold tracking-wide">
                                                                                {slot.time}
                                                                            </span>
                                                                        </div>
                                                                        {resolvedDate ? (
                                                                            <div
                                                                                className={`mt-1 px-1.5 py-0.5 rounded text-[10px] font-bold flex items-center justify-center gap-1 whitespace-nowrap ${
                                                                                    isSelected
                                                                                        ? 'bg-[#3D8B37]/30 text-[#A6D388]'
                                                                                        : 'bg-[#A6D388]/25 text-[#144D25]'
                                                                                }`}
                                                                            >
                                                                                <Calendar
                                                                                    size={10}
                                                                                    className={`shrink-0 ${
                                                                                        isSelected ? 'text-[#A6D388]' : 'text-[#144D25]'
                                                                                    }`}
                                                                                />
                                                                                <span>{resolvedDate}</span>
                                                                            </div>
                                                                        ) : slot.can_book === false ? (
                                                                            <div className="mt-1 text-[10px] font-semibold text-gray-400">
                                                                                {isAr ? 'غير متاح' : 'Unavailable'}
                                                                            </div>
                                                                        ) : null}
                                                                    </button>
                                                                );
                                                            })}
                                                        </div>
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    );
                                })()}

                                {selectedSlotId && sessionDate && (() => {
                                    const selectedSlotObj = (offerings?.available_times ?? [])
                                        .flatMap((d) => d.times ?? [])
                                        .find((s) => Number(s.id) === Number(selectedSlotId));
                                    const displayStart = (selectedSlotObj?.viewer_start_time || startTime).slice(0, 5);
                                    const displayEnd = (selectedSlotObj?.viewer_end_time || endTime).slice(0, 5);
                                    return (
                                        <div className="p-2.5 rounded-lg bg-primary/10 border border-primary/20 text-xs font-semibold text-navy flex items-center justify-between flex-wrap gap-2">
                                            <span className="flex items-center gap-1.5">
                                                <Calendar size={14} className="text-primary" />
                                                {isAr ? 'أول تاريخ متاح:' : 'First available date:'}{' '}
                                                {slotDates[Number(selectedSlotId)] || sessionDate}
                                            </span>
                                            <span className="flex items-center gap-1.5">
                                                <Clock size={14} className="text-primary" />
                                                {displayStart} - {displayEnd}
                                            </span>
                                        </div>
                                    );
                                })()}
                            </div>
                        )}
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label className="text-xs font-bold text-[var(--text-muted)] mb-1 block">
                                {isAr ? 'عنوان الحصة (اختياري)' : 'Session Title (Optional)'}
                            </label>
                            <input
                                type="text"
                                value={sessionTitle}
                                onChange={(e) => setSessionTitle(e.target.value)}
                                placeholder={isAr ? 'يُحدد تلقائياً إذا تُرك فارغاً' : 'Auto-generated if empty'}
                                className="w-full px-3 py-2 rounded-lg border border-[var(--border)] text-sm focus:outline-none focus:border-primary"
                            />
                        </div>
                        <div>
                            <label className="text-xs font-bold text-[var(--text-muted)] mb-1 flex items-center gap-1.5">
                                <DollarSign size={14} className="text-primary" />
                                {isAr ? 'السعر المسجل (ر.س) - اختياري' : 'Recorded Price (SAR) - Optional'}
                            </label>
                            <input
                                type="number"
                                min="0"
                                step="0.01"
                                value={price}
                                onChange={(e) => setPrice(e.target.value)}
                                placeholder="0.00"
                                className="w-full px-3 py-2 rounded-lg border border-[var(--border)] text-sm focus:outline-none focus:border-primary"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="text-xs font-bold text-[var(--text-muted)] mb-1 flex items-center gap-1.5">
                            <FileText size={14} className="text-primary" />
                            {isAr ? 'ملاحظات الأدمن (اختياري)' : 'Admin Notes (Optional)'}
                        </label>
                        <textarea
                            rows={2}
                            value={adminNotes}
                            onChange={(e) => setAdminNotes(e.target.value)}
                            placeholder={isAr ? 'مثال: حجز هاتفي عبر الإدارة' : 'e.g., Phone order booked by Admin'}
                            className="w-full px-3 py-2 rounded-lg border border-[var(--border)] text-sm focus:outline-none focus:border-primary"
                        />
                    </div>

                    <div className="flex gap-3 pt-3 border-t border-[var(--border)]">
                        <button
                            type="button"
                            onClick={handleClose}
                            disabled={submitting}
                            className="flex-1 py-2.5 px-4 rounded-[var(--radius-md)] font-semibold text-[var(--text-muted)] bg-[var(--light-bg)] hover:bg-[var(--border)] transition-colors"
                        >
                            {isAr ? 'إلغاء' : 'Cancel'}
                        </button>
                        <button
                            type="submit"
                            disabled={submitting}
                            className="flex-1 py-2.5 px-4 rounded-[var(--radius-md)] font-bold text-white bg-primary hover:bg-primary/90 transition-colors shadow-sm flex items-center justify-center gap-2 disabled:opacity-60"
                        >
                            {submitting && <Loader2 size={16} className="animate-spin" />}
                            {isAr ? 'تأكيد الحجز وإنشاء الحصة' : 'Confirm Booking & Create Session'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
};
