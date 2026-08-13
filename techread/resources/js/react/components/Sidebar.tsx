import { Bookmark, CheckSquare, FileText, LogOut, Settings, X } from "lucide-react";
import { Link, useLocation } from "react-router-dom";
import { useState } from "react";
import { useLogoutMutation } from "../features/auth/hooks/useLogoutMutation";
import { resolveLogoutError } from "../features/auth/resolveAuthError";
import ScreenErrorAlert from "./ScreenErrorAlert";

const menuItems = [
    { icon: FileText, label: "記事一覧", path: "/articles", enabled: true },
    // 後続工程で追加する機能は導線だけ残し、誤操作を防ぐため押せない状態にする
    { icon: Bookmark, label: "ブックマーク", path: "/bookmarks", enabled: false },
    { icon: CheckSquare, label: "意思決定済み", path: "/decisions", enabled: false },
    { icon: Settings, label: "設定", path: "/settings/profile", enabled: true },
];

type SidebarProps = {
    isMobileMenuOpen: boolean;
    onCloseMobileMenu: () => void;
}

/**
 * アプリ共通のサイドバーを表示する。
 *
 * モバイルでは画面外から開閉するため、親レイアウトから開閉状態を受け取る。
 */
export default function Sidebar({ isMobileMenuOpen, onCloseMobileMenu }: SidebarProps) {
    const location = useLocation();
    const logoutMutation = useLogoutMutation();
    const [logoutError, setLogoutError] = useState<string | null>(null);

    const handleLogout = (): void => {
        setLogoutError(null);

        logoutMutation.mutate(undefined, {
            onSuccess: () => { window.location.assign("/login"); },
            onError: (error: unknown) => { setLogoutError(resolveLogoutError(error)); },
        });
    };

    return (
        <>
            {logoutError && (
                <ScreenErrorAlert id="logout-error" message={logoutError} />
            )}

            {isMobileMenuOpen && (
                // 背景クリックでもモバイルメニューを閉じられるようにする
                <button type="button"
                    aria-label="メニューを閉じる"
                    className="fixed inset-0 z-40 bg-black/30 md:hidden"
                    onClick={onCloseMobileMenu} />
            )}

            <aside className={[
                "fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 flex-col border-r border-[#E5E7EB] bg-white transition-transform duration-200 md:static md:translate-x-0",
                isMobileMenuOpen ? "translate-x-0" : "-translate-x-full",
                ].join(" ")}>
                <div className="flex items-center justify-between border-b border-[#E5E7EB] px-6 py-5">
                    <div>
                        <h1 className="text-xl font-semibold text-[#1D1D1F]">TechRead</h1>
                        <p className="mt-1 text-xs text-[#6E6E73]">技術情報収集</p>
                    </div>

                    <button
                        type="button"
                        onClick={onCloseMobileMenu}
                        className="inline-flex h-9 w-9 items-center justify-center rounded-lg text-[#6E6E73] hover:bg-[#F5F5F7] md:hidden"
                        aria-label="メニューを閉じる">
                        <X className="h-5 w-5" />
                    </button>
                </div>
                <nav className="flex-1 p-4">
                    <ul className="space-y-1">
                        {menuItems.map((item) => {
                            const isActive = location.pathname === item.path ||
                                (item.path.startsWith("/settings") && location.pathname.startsWith("/settings"));
                            const Icon = item.icon;

                            if (!item.enabled) {
                                return (
                                    <li key={item.path}>
                                        <button
                                            type="button"
                                            disabled
                                            className="flex w-full cursor-not-allowed items-center gap-3 rounded-lg px-4 py-3 text-sm text-[#C7C7CC]"
                                        >
                                            <Icon className="h-5 w-5" />
                                            <span>{item.label}</span>
                                        </button>
                                    </li>
                                );
                            }

                            return (
                                <li key={item.path}>
                                    <Link to={item.path}
                                        onClick={onCloseMobileMenu}
                                        className={["flex items-center gap-3 rounded-lg px-4 py-3 text-sm transition-colors",
                                        isActive ? "bg-[#505081] text-white" : "text-[#6E6E73] hover:bg-[#F5F5F7] hover:text-[#1D1D1F]",].join(" ")} >
                                        <Icon className="h-5 w-5" />
                                        <span>{item.label}</span>
                                    </Link>
                                </li>
                            );
                        })}
                    </ul>
                </nav>

                <div className="border-t border-[#E5E7EB] p-4">

                    <button
                        type="button"
                        onClick={handleLogout}
                        disabled={logoutMutation.isPending}
                        aria-busy={logoutMutation.isPending}
                        aria-describedby={logoutError ? "logout-error" : undefined}
                        className="flex w-full items-center gap-3 rounded-lg px-4 py-3 text-sm text-[#6E6E73] transition-colors hover:bg-[#F5F5F7] hover:text-[#1D1D1F] disabled:cursor-not-allowed disabled:opacity-60">
                        <LogOut className="h-5 w-5" aria-hidden="true" />
                        <span>
                            {logoutMutation.isPending ? "ログアウト中..." : "ログアウト"}
                        </span>
                    </button>
                </div>
            </aside>
        </>
    );
}
