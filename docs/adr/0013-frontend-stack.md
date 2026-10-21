# ADR-0013: Stack frontend

- Trạng thái: Chấp nhận (riêng mục CSS còn chờ chốt)
- Ngày: 2026-10-21

## Quyết định
- React 19 + TypeScript `strict` + Vite, ESLint.
- **React Router** cho routing.
- **TanStack Query** cho mọi server state (cache, polling trạng thái import/chấm, mutation autosave).
- **Vitest + Testing Library** cho test.
- **Type API sinh tự động** từ DTO/Resource backend bằng `spatie/typescript-transformer` vào `frontend/src/types/api/`, nếu package hỗ trợ Laravel 13 (M0-03). Nếu không: viết type tay trong `src/types/api/` và có test contract ở backend.
- Tổ chức theo feature: `src/features/<feature>/`.
- **CSS: chưa chốt.** Đề xuất Tailwind CSS. Chốt trước M0-07.

## Hệ quả
- Không dùng Redux/Zustand trong MVP; state UI cục bộ dùng hook React.
- Node phải ≥ 20 LTS (máy dev hiện có Node 10, cần nâng cấp).
