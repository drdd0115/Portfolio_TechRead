import type { ReactNode } from 'react';

type AuthLayoutProps = {
    title: string;
    description?: string;
    children: ReactNode;
};

/**
 * ログインや新規登録で共通利用する認証画面レイアウト。
 */
export default function AuthLayout({ title, description, children }: AuthLayoutProps) {
    return (
        <main className="grid min-h-screen place-items-center bg-[#F5F5F7] px-4 py-12">
            <div className="w-full max-w-md">
                <header className="mb-12 text-center">
                    <p className="text-[40px] font-semibold leading-[1.2] text-[#1D1D1F]">
                        TechRead
                    </p>

                    <p className="mt-3 text-base leading-[1.6] text-[#6E6E73]">
                        技術情報を効率的に収集・管理
                    </p>
                </header>

                <section className="rounded-xl border border-[#E5E5E7] bg-white p-6 shadow-sm md:p-8">
                    <div className="mb-8">
                        <h1 className="text-left text-[28px] font-semibold leading-[1.3] tracking-[0.01em] text-[#1D1D1F]">
                            {title}
                        </h1>

                        {description && (
                            <p className="mt-4 text-left text-sm leading-6 text-[#6E6E73]">
                                {description}
                            </p>
                        )}
                    </div>

                    {children}
                </section>
            </div>
        </main>
    );
}
