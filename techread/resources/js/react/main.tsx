import React from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import App from './App';

// React Queryのキャッシュをアプリ全体で共有する
const queryClient = new QueryClient();

const element = document.getElementById('app');

if (element) {
    // LaravelのBladeに用意した#appへReactアプリをマウントする
    createRoot(element).render(
        <React.StrictMode>
            <BrowserRouter>
                <QueryClientProvider client={queryClient}>
                    <App />
                </QueryClientProvider>
            </BrowserRouter>
        </React.StrictMode>
    );
}
