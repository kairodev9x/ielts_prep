# frontend/CLAUDE.md

Rule riêng cho SPA React. Đọc kèm `../CLAUDE.md`, `../docs/CONVENTIONS.md` §8, `../SPEC.md` (hành vi từng màn hình).

> Viết trước khi scaffold. Task M0-07 phải cập nhật mục Lệnh theo thực tế.

## Yêu cầu

Node ≥ 20 LTS (máy dev hiện có Node 10 — phải nâng cấp, ví dụ `nvm install --lts`).

## Lệnh

```bash
npm run dev         # http://localhost:5173, proxy /api và /sanctum sang :8000
npm run build
npm run lint
npm run typecheck   # tsc --noEmit
npm run test        # Vitest
```

Backend phải chạy (`php artisan serve`) thì app mới đăng nhập được.

## Cấu trúc

```
src/
├── app/            router.tsx, providers.tsx (QueryClient, Router), layouts/
├── features/
│   ├── auth/       S-01, S-02
│   ├── home/       S-00
│   ├── imports/    S-10, S-11
│   ├── exams/      S-12 (review), S-20 (thư viện)
│   ├── practice/   S-30, S-31
│   ├── writing/    S-40, S-41, S-42
│   └── profile/    S-50
├── shared/
│   ├── api/        client.ts (fetch + XSRF + xử lý lỗi), queryKeys.ts
│   ├── ui/         Button, Input, Dialog, Spinner, EmptyState, ErrorState…
│   ├── hooks/
│   └── lib/
└── types/api/      type sinh từ backend — không sửa tay
```

Mỗi feature: `api/` (hàm gọi API + hook TanStack Query), `components/`, `pages/`, `hooks/`.

## Auth với backend (ADR-0010)

Cookie session của Sanctum, không token. Vite proxy `/api` và `/sanctum` sang `http://localhost:8000`.

1. `GET /sanctum/csrf-cookie` một lần trước login/register (nhận cookie `XSRF-TOKEN`).
2. Mọi request ghi (POST/PUT/PATCH/DELETE) gửi header `X-XSRF-TOKEN` = giá trị cookie `XSRF-TOKEN` (đã URL-decode), `Accept: application/json`, `credentials: 'include'`. Thiếu header → 419.
3. `POST /api/register` {name, email, password, password_confirmation} → 201 và đã đăng nhập.
4. `POST /api/login` {email, password} → 200; sai → 422 `errors.email`; quá 5 lần/phút → 429.
5. `GET /api/me` → 200 `{data: {id, name, email}}` hoặc 401 khi chưa đăng nhập.
6. `POST /api/logout` → 204.

## Quy tắc

- Server state chỉ qua TanStack Query. Query key tập trung ở `shared/api/queryKeys.ts`.
- Mọi gọi API đi qua `shared/api/client.ts`; không gọi `fetch` rải rác.
- Type response lấy từ `src/types/api/`. Thiếu type → sửa DTO/Resource backend rồi sinh lại, không viết type tay trùng.
- Màn làm bài: timer theo `deadline` server; autosave bằng mutation debounce ~1 giây; `beforeunload` cảnh báo khi đang thi.
- Polling trạng thái (import, chấm Writing) bằng `refetchInterval`, tắt khi trạng thái kết thúc.
- Mọi màn có loading, rỗng, lỗi (dùng component trong `shared/ui`).
- Text giao diện tiếng Việt; nội dung đề giữ nguyên.
- Không `any`, không `// eslint-disable` thiếu lý do, không `useEffect` để đồng bộ dữ liệu server.

## Những lỗi hay mắc — đừng làm

| Đừng | Làm thế này |
| --- | --- |
| `useEffect(() => { fetch(...).then(setData) }, [])` | `useQuery` |
| Lưu danh sách đề vào Context | `useQuery(['exams'])` |
| Tự đếm ngược bằng `setInterval` làm nguồn sự thật | Tính từ `deadline` mỗi tick |
| Viết interface `Exam { ... }` tay | Import từ `src/types/api/` |
| Component 500 dòng làm cả màn | Tách theo vùng UI trong `components/` |

## CSS

Chưa chốt (ADR-0013). Không thêm thư viện CSS/UI trước khi người dùng chốt.

## Hook đang bật

Sau mỗi lần sửa file `.ts`/`.tsx` trong `frontend/src/`: ESLint `--fix` chạy tự động (khi đã cài).
