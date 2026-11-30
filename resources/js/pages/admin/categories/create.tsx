import { Form, Head, Link } from '@inertiajs/react';
import CategoryController from '@/actions/App/Http/Controllers/Admin/CategoryController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { create, index } from '@/routes/admin/categories';

export default function CategoriesCreate() {
    return (
        <>
            <Head title="カテゴリー新規登録" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <h1 className="text-xl font-semibold">カテゴリー新規登録</h1>
                <Form
                    {...CategoryController.store.form()}
                    className="max-w-2xl space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">カテゴリー名</Label>

                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    autoFocus
                                    maxLength={255}
                                    placeholder="例: 歴史"
                                    aria-invalid={!!errors.name}
                                />

                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">説明</Label>

                                <Textarea
                                    id="description"
                                    name="description"
                                    required
                                    className="min-h-32"
                                    maxLength={1000}
                                    placeholder="このカテゴリーの説明を入力してください。"
                                    aria-invalid={!!errors.description}
                                />

                                <InputError message={errors.description} />
                            </div>

                            <div className="flex items-center gap-2">
                                <Button type="submit" disabled={processing}>
                                    登録
                                </Button>

                                {/* キャンセルで AS-02 へ戻る */}
                                <Button asChild variant="outline">
                                    <Link href={index().url}>キャンセル</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

// 一覧画面と同様に AppLayout のパンくずを定義
CategoriesCreate.layout = {
    breadcrumbs: [
        {
            title: 'カテゴリー一覧',
            href: index().url,
        },
        {
            title: '新規登録',
            href: create().url,
        },
    ],
};
