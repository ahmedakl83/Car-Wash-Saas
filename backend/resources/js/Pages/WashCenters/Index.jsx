import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm, router } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import DangerButton from '@/Components/DangerButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { useState } from 'react';

export default function Index({ auth, washCenters }) {
    const [editingCenter, setEditingCenter] = useState(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        name: '',
        address: '',
        phone: '',
        manager_name: '',
        manager_phone: '',
        manager_password: '',
    });

    const submit = (e) => {
        e.preventDefault();
        if (editingCenter) {
            put(route('wash-centers.update', editingCenter.id), {
                onSuccess: () => {
                    reset();
                    setEditingCenter(null);
                },
            });
        } else {
            post(route('wash-centers.store'), {
                onSuccess: () => reset(),
            });
        }
    };

    const handleEdit = (center) => {
        setEditingCenter(center);
        const manager = center.users && center.users.length > 0 ? center.users[0] : null;
        setData({
            name: center.name || '',
            address: center.address || '',
            phone: center.phone || '',
            manager_name: manager ? manager.name : '',
            manager_phone: manager ? manager.phone : '',
            manager_password: '', // Leave blank for edit unless changing
        });
        clearErrors();
        window.scrollTo(0, 0);
    };

    const cancelEdit = () => {
        setEditingCenter(null);
        reset();
        clearErrors();
    };

    const handleDelete = (id) => {
        if (confirm('هل أنت متأكد من حذف هذه المغسلة؟ سيتم حذف جميع بياناتها.')) {
            router.delete(route('wash-centers.destroy', id));
        }
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={<h2 className="font-semibold text-xl text-gray-800 leading-tight">إدارة المغاسل</h2>}
        >
            <Head title="المغاسل" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    {/* Form */}
                    <div className="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                        <section>
                            <header>
                                <h2 className="text-lg font-medium text-gray-900">
                                    {editingCenter ? 'تعديل بيانات المغسلة' : 'إضافة مغسلة جديدة'}
                                </h2>
                                <p className="mt-1 text-sm text-gray-600">
                                    {editingCenter ? 'قم بتحديث بيانات المغسلة أو مديرها.' : 'قم بإنشاء مغسلة جديدة مع حساب المدير الخاص بها.'}
                                </p>
                            </header>

                            <form onSubmit={submit} className="mt-6 space-y-6">
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <InputLabel htmlFor="name" value="اسم المغسلة" />
                                        <TextInput
                                            id="name"
                                            value={data.name}
                                            onChange={(e) => setData('name', e.target.value)}
                                            required
                                            isFocused
                                            className="mt-1 block w-full"
                                        />
                                        <InputError message={errors.name} className="mt-2" />
                                    </div>

                                    <div>
                                        <InputLabel htmlFor="address" value="العنوان" />
                                        <TextInput
                                            id="address"
                                            value={data.address}
                                            onChange={(e) => setData('address', e.target.value)}
                                            className="mt-1 block w-full"
                                        />
                                        <InputError message={errors.address} className="mt-2" />
                                    </div>

                                    <div>
                                        <InputLabel htmlFor="phone" value="هاتف المغسلة" />
                                        <TextInput
                                            id="phone"
                                            value={data.phone}
                                            onChange={(e) => setData('phone', e.target.value)}
                                            className="mt-1 block w-full"
                                        />
                                        <InputError message={errors.phone} className="mt-2" />
                                    </div>
                                </div>

                                <hr />
                                <h3 className="text-md font-medium text-gray-900">بيانات حساب المدير</h3>

                                <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div>
                                        <InputLabel htmlFor="manager_name" value="اسم المدير" />
                                        <TextInput
                                            id="manager_name"
                                            value={data.manager_name}
                                            onChange={(e) => setData('manager_name', e.target.value)}
                                            required
                                            className="mt-1 block w-full"
                                        />
                                        <InputError message={errors.manager_name} className="mt-2" />
                                    </div>

                                    <div>
                                        <InputLabel htmlFor="manager_phone" value="رقم هاتف المدير (لتسجيل الدخول)" />
                                        <TextInput
                                            id="manager_phone"
                                            value={data.manager_phone}
                                            onChange={(e) => setData('manager_phone', e.target.value)}
                                            required
                                            className="mt-1 block w-full"
                                        />
                                        <InputError message={errors.manager_phone} className="mt-2" />
                                    </div>

                                    <div>
                                        <InputLabel htmlFor="manager_password" value={editingCenter ? "كلمة المرور (اتركها فارغة لعدم التغيير)" : "كلمة المرور"} />
                                        <TextInput
                                            id="manager_password"
                                            type="password"
                                            value={data.manager_password}
                                            onChange={(e) => setData('manager_password', e.target.value)}
                                            required={!editingCenter}
                                            className="mt-1 block w-full"
                                        />
                                        <InputError message={errors.manager_password} className="mt-2" />
                                    </div>
                                </div>

                                <div className="flex items-center gap-4">
                                    <PrimaryButton disabled={processing}>{editingCenter ? 'تحديث' : 'حفظ وإضافة'}</PrimaryButton>
                                    {editingCenter && (
                                        <SecondaryButton onClick={cancelEdit}>إلغاء</SecondaryButton>
                                    )}
                                </div>
                            </form>
                        </section>
                    </div>

                    {/* List of Wash Centers */}
                    <div className="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                        <h2 className="text-lg font-medium text-gray-900 mb-4">قائمة المغاسل</h2>
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">اسم المغسلة</th>
                                        <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">العنوان</th>
                                        <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المدير</th>
                                        <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">هاتف المدير</th>
                                        <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody className="bg-white divide-y divide-gray-200">
                                    {washCenters.map((center) => (
                                        <tr key={center.id}>
                                            <td className="px-6 py-4 whitespace-nowrap">{center.name}</td>
                                            <td className="px-6 py-4 whitespace-nowrap">{center.address}</td>
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                {center.users && center.users.length > 0 ? center.users[0].name : '-'}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                {center.users && center.users.length > 0 ? center.users[0].phone : '-'}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap space-x-2 space-x-reverse">
                                                <SecondaryButton size="sm" onClick={() => handleEdit(center)}>
                                                    تعديل
                                                </SecondaryButton>
                                                <DangerButton size="sm" onClick={() => handleDelete(center.id)}>
                                                    حذف
                                                </DangerButton>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
