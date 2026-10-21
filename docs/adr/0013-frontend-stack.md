# ADR-0013: Stack frontend

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21 (CSS chốt và cài đặt ở M0-07)

## Quyết định

| Phần | Lựa chọn | Phiên bản (M0-07) |
| --- | --- | --- |
| UI | React 19, function component + hook | 19.3 |
| Ngôn ngữ | TypeScript, `strict` + `noUncheckedIndexedAccess`, `noPropertyAccessFromIndexSignature` | 6.0 |
| Build / dev server | Vite, proxy `/api` + `/sanctum` sang `:8000` | 8.3 |
| CSS | **Tailwind CSS v4** (plugin `@tailwindcss/vite`), token ngữ nghĩa trong `@theme` (`brand`, `danger`, `success`, `warning`). Không dùng shadcn/ui; component UI tự viết trong `src/shared/ui` | 4.3 |
| Routing | React Router (data router, `createBrowserRouter`) | 8.5 |
| Server state | TanStack Query | 5.104 |
| Test | Vitest + Testing Library + user-event + jsdom | Vitest 5 |
| Lint | ESLint 9 flat config: `typescript-eslint` strictTypeChecked + stylisticTypeChecked, `react-hooks` (gồm rule React Compiler), `react-refresh`, `jsx-a11y` strict | ESLint 9.39 |
| Format | Prettier + `prettier-plugin-tailwindcss` (sắp xếp class) | 3.9 |
| Node | 24 LTS, ghim trong `frontend/.nvmrc` | |

- Tổ chức theo feature: `src/features/<feature>/{api,components,pages}`; dùng chung ở `src/shared/{api,ui,hooks,lib}`; khung app ở `src/app/`.
- **Type API:** M0-07 viết tay `src/types/api/learner.ts` + hàm parse runtime ở `features/*/api`. Sinh type tự động bằng `spatie/typescript-transformer` quyết định ở M1-08 (transformer đọc được Data object và enum, **không** đọc được mảng trả về từ `JsonResource::toArray()` — có thể phải trả response bằng `spatie/laravel-data`).

## Lý do các lựa chọn phiên bản
- **ESLint 9 thay vì 10:** `eslint-plugin-jsx-a11y` 6.10 chỉ khai báo hỗ trợ ESLint ≤ 9. npm báo ESLint 9 đã hết hỗ trợ; chuyển lên 10 khi jsx-a11y hỗ trợ (chỉ ảnh hưởng tooling dev, không ảnh hưởng bundle).
- **TypeScript 6.0 thay vì 7:** `typescript-eslint` 8.72 yêu cầu TypeScript `< 6.1`.
- **Không dùng oxlint** (mặc định mới của template Vite): cần lint có type-check và a11y strict ở mức của `typescript-eslint` + `jsx-a11y`.
- **Không thêm thư viện form / validation (react-hook-form, zod) ở M0-07:** hai form auth đủ đơn giản với `useFormState` tự viết. Xem lại khi làm màn review đề (M2-09) — form lớn, lồng nhau.

## Hệ quả
- Không dùng Redux/Zustand trong MVP; state UI cục bộ dùng hook React.
- Mọi lệnh frontend chạy với Node của `.nvmrc` (`nvm use`); hook và `scripts/check.sh` tự làm việc này.
- Thông báo validation từ backend đang là tiếng Anh; form tự validate phía client bằng tiếng Việt và map các lỗi server đã biết (email trùng, sai thông tin đăng nhập). Bản địa hoá backend là việc riêng.
