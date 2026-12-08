# frontend/CLAUDE.md

Rule riêng cho SPA React. Đọc kèm `../CLAUDE.md`, `../docs/CONVENTIONS.md` §8, `../SPEC.md` (hành vi từng màn hình), `../docs/adr/0013-frontend-stack.md` (phiên bản và lý do).

**Chất lượng FE là yêu cầu cứng của người dùng:** không làm hời hợt, chia component đàng hoàng, đúng chuẩn (a11y, type chặt, test). Một màn hình = page mỏng ghép từ component có trách nhiệm rõ.

## Môi trường

Node 24, ghim trong `.nvmrc`. Máy mặc định là Node 10 → **luôn `nvm use` trong `frontend/` trước khi chạy lệnh** (hook và `scripts/check.sh` tự làm).

## Lệnh

```bash
nvm use
npm run dev           # http://localhost:5173, proxy /api và /sanctum sang :8000 (cần php artisan serve)
npm run build         # tsc -b && vite build
npm run typecheck     # tsc -b
npm run lint          # ESLint strict, --max-warnings 0
npm run format        # Prettier (+ sắp xếp class Tailwind)
npm run format:check
npm run test          # Vitest một lần
npm run test:watch
```

## Cấu trúc

```
src/
├── main.tsx
├── app/                  khung ứng dụng
│   ├── App.tsx           QueryClientProvider + RouterProvider
│   ├── routes.tsx        cây route (guard → layout → page)
│   ├── queryClient.ts    retry: không retry lỗi 4xx
│   ├── styles.css        Tailwind + token @theme
│   ├── layouts/          AppLayout (header, skip link), AuthLayout, AppHeader, Brand
│   └── pages/            NotFoundPage, RouteErrorPage
├── features/<feature>/
│   ├── api/              <feature>Api.ts (gọi apiRequest + parse) và queries.ts (hook TanStack Query)
│   ├── components/       component riêng của feature
│   ├── pages/            page mỏng: đọc params, ghép component, đặt <title>
│   └── *.ts              logic thuần (validation, redirect…) + *.test.ts cạnh nó
├── shared/
│   ├── api/              client.ts, errors.ts (ApiError/ValidationError/NetworkError, describeError, readDomainError), parse.ts (readString/readList… kiểm payload), cookies.ts, queryKeys.ts
│   ├── ui/               Button (+ buttonStyles), ButtonLink, Skeleton / ListSkeleton, Field (label/hint/lỗi) → TextField, TextAreaField, SelectField; RadioGroup, Tabs, ConfirmDialog (`<dialog>` gốc, `confirmVariant="danger"` cho bước không hoàn tác), BandLineChart, CountdownClock, Badge, Alert, Card, Spinner, PageLoader, ErrorState, EmptyState, TextLink
│   ├── hooks/            useFormState (có `reset()`), useBeforeUnload, useCountdown, useLocalDraft (localStorage có try/catch)
│   ├── ielts/            questionTypes (nhãn, FIXED_CHOICES), modules (nhãn, lựa chọn Academic / GT), writingCriteria, readers (option, word limit…), wordLimit
│   └── lib/              cx, guards (isRecord…), format (formatDateTime), countdown, bandChart
├── types/api/            generated.ts sinh từ backend (`php artisan typescript:transform`, ADR-0016) — không sửa tay; file khác chỉ re-export / đặt tên
└── test/                 setup.ts, fetchMock.ts (mockFetch theo "METHOD /path"), renderApp.tsx (render cây route thật), importFixtures.ts, examFixtures.ts, practiceFixtures.ts; `renderApp(path, userOptions)` nhận option của user-event (fake timers)
```

Feature hiện có: `auth` (S-01, S-02, S-04 `/forgot-password`, S-05 `/reset-password`, guard, logout; thông báo trên trang đăng nhập qua `?notice=` — chỉ nhận giá trị trong `loginNotice.ts`), `account` (S-03 `/account`: thông tin, đổi mật khẩu, xoá tài khoản — mở từ tên người học ở header), `home` (S-00: bài dở, import gần đây, điểm yếu nổi bật, hướng dẫn người mới), `imports` (S-10 `/imports/new`, S-11 `/imports` — thử lại / xoá import lỗi), `exams` (S-12 `/exam-versions/:id/review` — sửa cả cấu trúc bản nháp, S-13 `/exams/new`, S-20 `/exams` — đổi tên, ẩn đề, mục "Đề đã ẩn"), `practice` (S-30 `/attempts/:id` — Luyện tập có Tạm dừng, S-31 `/attempts/:id/result`, S-32 `/attempts` — lịch sử, bộ lọc đề / chế độ trên URL, `useInfiniteQuery` + Xem thêm). `profile` (S-50 `/stats`, gợi ý luyện tập US-51 — dùng lại trên trang chủ), `writing` (S-40 `/writing/new`, S-41 `/writing/:id`, S-42 `/writing`).

- Upload file: `apiRequest` nhận `FormData` làm body (multipart, không tự đặt `Content-Type`). Lỗi nghiệp vụ `{error: {code, message, details}}` đọc bằng `readDomainError(error)`.
- Payload mới: đọc bằng các reader trong `shared/api/parse.ts` (báo đúng đường dẫn field sai).
- Màn có nhiều khối sửa riêng (S-12): mỗi khối là một `<form>` có state cục bộ + nút Lưu; mutation thành công thay đúng khối đó trong cache (`setQueryData`), khối khác giữ input chưa lưu. Tab / bộ lọc ẩn bằng `hidden`, không unmount.
- Màn làm bài: `useAnswerAutosave` (debounce 1 s mỗi câu, các lần lưu cùng câu nối tiếp nhau, `flush()` trước khi nộp, tạm dừng và khi rời màn — trả `false` nếu còn câu chưa lưu được); `useCountdown` tính lại từ `deadline` mỗi giây; câu "chọn TWO" lưu mỗi câu một chữ cái (xếp theo alphabet). Test dùng `vi.useFakeTimers({ shouldAdvanceTime: true })` + `renderApp(path, { advanceTimers })`. jsdom không có `showModal` → polyfill trong `test/setup.ts`.
- Biểu đồ: tự vẽ (bảng + thanh HTML, SVG), không thư viện; theo skill dataviz — một series thì không legend, giá trị ở đầu thanh / cuối đường, điểm có vùng bấm lớn hơn và nhận focus, luôn có bảng số liệu. Màu chỉ token (`brand`, `danger`, `slate`).
- pdf.js chỉ qua `features/imports/pdf/pdfPreview.ts` (`openPdfPreview` → `PdfPreview`); import kiểu bằng `import type` để pdf.js nằm ở chunk riêng. Test mock module này (`vi.mock`), jsdom không chạy được pdf.js.

## Auth với backend (ADR-0010)

Cookie session của Sanctum, không token. `shared/api/client.ts` lo hết:

1. Request ghi đầu tiên mà chưa có cookie `XSRF-TOKEN` → tự gọi `GET /sanctum/csrf-cookie`.
2. Mọi request gửi `Accept: application/json`, `X-Requested-With`, `X-XSRF-TOKEN` (từ cookie), `credentials: same-origin`.
3. 419 (CSRF hết hạn) → lấy cookie mới, thử lại đúng một lần.
4. Endpoint: `POST /api/register` (201), `POST /api/login` (200 / 422 / 429), `GET /api/me` (200 `{data}` / 401), `POST /api/logout` (204).

## Quy tắc component

- **Page** (`pages/`): mỏng — đọc route params, đặt `<title>` (React 19), ghép component. Không gọi API trực tiếp, không chứa form dài.
- **Component feature**: một trách nhiệm (form, danh sách, thẻ…); nhận dữ liệu qua props hoặc hook của feature.
- **UI dùng chung** (`shared/ui`): không biết gì về nghiệp vụ; có `variant`/`size` khi hợp lý; nhận `className` để căn chỉnh từ ngoài; nhận `ref` như prop (React 19).
- Thêm UI dùng chung khi có ít nhất 2 chỗ dùng hoặc là primitive (button, field, dialog…).
- Export có tên (named export), một component chính mỗi file, tên file = tên component.
- Import bằng alias `@/…`, không `../` (ESLint chặn).

## Quy tắc chung

- Server state chỉ qua TanStack Query; key ở `shared/api/queryKeys.ts`. Không `useEffect` để tải dữ liệu.
- Mọi gọi API qua `apiRequest`; response được parse/kiểm tra runtime trước khi dùng (`isRecord`…), không `as` mù.
- Form: `useFormState` + hàm validate thuần (có test) + thông báo tiếng Việt; `noValidate` trên `<form>`; lỗi → focus field lỗi đầu tiên; lỗi chung hiển thị bằng `<Alert variant="error">`.
- Mọi màn có trạng thái loading (`ListSkeleton` cho danh sách / thống kê, `Spinner` cho màn chi tiết), rỗng (`EmptyState`), lỗi (`ErrorState`/`Alert` + thử lại).
- 401 ở bất kỳ query / mutation nào → `queryClient` đặt learner = null → `RequireAuth` đưa về login rồi quay lại trang cũ.
- A11y: mọi input có label; lỗi gắn `aria-invalid` + `aria-describedby`; nút loading có `aria-busy`; landmark `header/nav/main`; skip link; không `autoFocus` (jsx-a11y strict).
- Màu chỉ dùng token ngữ nghĩa (`brand`, `danger`, `success`, `warning`) hoặc `slate` cho trung tính; không mã màu cứng.
- Text giao diện tiếng Việt; nội dung đề giữ nguyên tiếng Anh.
- Không `any`, không `// eslint-disable` thiếu lý do, không API deprecated (lint bắt).
- Màn làm bài: timer theo `deadline` server; autosave mutation debounce ~1 giây; `beforeunload` khi đang thi. Polling trạng thái bằng `refetchInterval`, tắt khi xong.

## Test

- Logic thuần → unit test cạnh file (`validation.test.ts`, `redirect.test.ts`).
- Component UI dùng chung → test hành vi và a11y (`TextField.test.tsx`).
- Luồng người dùng → test tích hợp với `renderApp(path)` + `mockFetch({...})`, đi theo AC trong SPEC (`authFlow.test.tsx`). Truy vấn bằng role/label như người dùng, không bằng class.
- Tên test là câu hành vi, không mã SPEC/AC: `it('registers and opens the home page')`, không `… (AC1)`. JSDoc chỉ khi thêm thông tin ngoài type, một dòng khi được; không `SPEC US-xx` trong comment (`docs/CONVENTIONS.md` §7.1).

## Những lỗi hay mắc — đừng làm

| Đừng | Làm thế này |
| --- | --- |
| `useEffect(() => { fetch(...).then(setData) }, [])` | `useQuery` với hàm trong `features/*/api` |
| Gom ref vào object rồi đọc khi render (`ref={refs.email}`) | Mỗi field một `useRef`; bảng tra ref tạo trong event handler (rule `react-hooks/refs`) |
| `FormEvent`, `queryClient.fetchQuery` | `SubmitEvent`, `queryClient.query` (bản cũ đã deprecated) |
| `navigate(redirect)` với redirect từ URL | `safeRedirectPath()` trước (chống open redirect) |
| Tự đếm ngược bằng `setInterval` làm nguồn sự thật | Tính từ `deadline` mỗi tick |
| Component 300 dòng làm cả màn | Tách theo vùng UI trong `components/` |
| `className="text-red-600"` | `text-danger-700` (token) |

## Hook đang bật

Sau mỗi lần sửa `.ts`/`.tsx`/`.css` trong `frontend/src/`: Prettier `--write` rồi ESLint `--fix` (dùng Node của `.nvmrc`).
