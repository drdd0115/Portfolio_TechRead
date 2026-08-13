import type { ReactNode } from "react";
import { Link, useLocation } from "react-router-dom";

type SettingsLayoutProps = {
    title: string;
    description: string;
    children: ReactNode;
};

const settingsNavigation = [
    {
        label: "プロフィール",
        path: "/settings/profile",
    },
    {
        label: "セキュリティ",
        path: "/settings/security",
    },
] as const;

/**
 * 設定画面で共通利用する見出しとナビゲーションを表示する。
 */
export default function SettingsLayout({title, description, children}: SettingsLayoutProps) {
    const location = useLocation();

    return (
        <div className="mx-auto w-full max-w-4xl px-4 py-8 md:px-8 md:py-12">
            <header>
                <h1 className="text-[32px] font-semibold leading-[1.3] text-[#1D1D1F]">
                    設定
                </h1>

                <p className="mt-4 text-base leading-[1.6] text-[#6E6E73]">
                    アカウント情報とセキュリティ設定を管理します。
                </p>
            </header>

            <nav aria-label="設定メニュー" className="mt-8 border-b border-[#E5E7EB]">
                <ul className="flex gap-6">
                    {settingsNavigation.map((item) => {
                        const isActive = location.pathname === item.path;

                        return (
                            <li key={item.path}>
                                <Link
                                    to={item.path}
                                    aria-current={isActive ? "page" : undefined}
                                    className={[
                                        "inline-flex border-b-2 px-1 py-3 text-base font-medium",
                                        isActive
                                            ? "border-[#505081] text-[#505081]"
                                            : "border-transparent text-[#6E6E73] hover:text-[#1D1D1F]",
                                    ].join(" ")}
                                >
                                    {item.label}
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </nav>

            <section className="mt-8 rounded-xl border border-[#E5E7EB] bg-white p-6 shadow-sm md:p-8">
                <div className="mb-8">
                    <h2 className="text-2xl font-semibold leading-[1.3] text-[#1D1D1F]">
                        {title}
                    </h2>

                    <p className="mt-4 text-base leading-[1.6] text-[#6E6E73]">
                        {description}
                    </p>
                </div>

                {children}
            </section>
        </div>
    );
}