export type AttemptGroupResource = {
readonly id: number,
readonly questionType: QuestionType,
readonly instruction: string,
readonly options: OptionResource[] | null,
readonly wordLimit: WordLimitResource | null,
readonly questions: AttemptQuestionResource[],
};
export type AttemptHistoryItemResource = {
readonly id: number,
readonly examId: number,
readonly examTitle: string,
readonly mode: AttemptMode,
readonly sectionPosition: number | null,
readonly sectionTitle: string | null,
readonly rawScore: number,
readonly questionCount: number,
readonly band: number | null,
readonly submittedAt: string,
};
export type AttemptHistoryPageResource = {
readonly attempts: AttemptHistoryItemResource[],
readonly nextPage: number | null,
};
export type AttemptInProgressResource = {
readonly id: number,
readonly examTitle: string,
readonly mode: AttemptMode,
readonly sectionPosition: number | null,
readonly answeredCount: number,
readonly questionCount: number,
readonly startedAt: string,
readonly deadline: string | null,
};
export type AttemptMode = 'practice' | 'test';
export type AttemptQuestionResource = {
readonly id: number,
readonly number: number,
readonly prompt: string | null,
readonly options: OptionResource[] | null,
};
export type AttemptResource = {
readonly id: number,
readonly examVersionId: number,
readonly examTitle: string,
readonly module: Module,
readonly mode: AttemptMode,
readonly status: AttemptStatus,
readonly startedAt: string,
readonly deadline: string | null,
readonly sections: AttemptSectionResource[],
readonly answers: SavedAnswerResource[],
};
export type AttemptResultResource = {
readonly id: number,
readonly examVersionId: number,
readonly examTitle: string,
readonly module: Module,
readonly mode: AttemptMode,
readonly rawScore: number,
readonly questionCount: number,
readonly band: number | null,
readonly submittedAt: string,
readonly questions: QuestionResultResource[],
readonly byQuestionType: QuestionTypeResultResource[],
};
export type AttemptSectionResource = {
readonly id: number,
readonly position: number,
readonly title: string | null,
readonly passage: string | null,
readonly groups: AttemptGroupResource[],
};
export type AttemptStatus = 'in_progress' | 'submitted' | 'scored';
export type BandPointResource = {
readonly attemptId: number,
readonly examVersionId: number,
readonly band: number,
readonly rawScore: number,
readonly scoredAt: string,
};
export type CriterionMasteryResource = {
readonly criterion: WritingCriterion,
readonly averageBand: number | null,
readonly sampleSize: number,
readonly isWeakness: boolean,
};
export type CriterionOverviewResource = {
readonly criteria: CriterionMasteryResource[],
readonly window: number,
readonly minEssays: number,
readonly gap: number,
};
export type CriterionScoreResource = {
readonly criterion: WritingCriterion,
readonly band: number,
readonly feedback: string,
readonly issues: WritingIssueResource[],
};
export type CursorPaginatedDataCollection<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type CursorPaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
path: string,
per_page: number,
next_cursor: string | null,
next_page_url: string | null,
prev_cursor: string | null,
prev_page_url: string | null,
},
};
export type CursorPaginatorInterface<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type ExamSummaryResource = {
readonly id: number,
readonly title: string,
readonly module: Module,
readonly skill: Skill,
readonly publishedVersionId: number | null,
readonly draftVersionId: number | null,
readonly attemptCount: number,
readonly lastBand: number | null,
readonly inProgressAttemptId: number | null,
};
export type ExamVersionResource = {
readonly id: number,
readonly examId: number,
readonly number: number,
readonly state: ExamVersionStatus,
readonly publishedAt: string | null,
readonly title: string,
readonly module: Module,
readonly skill: Skill,
readonly sections: SectionResource[],
};
export type ExamVersionStatus = 'draft' | 'published';
export type GradingFailure = 'invalid_ai_response' | 'grading_error';
export type ImportFailure = 'invalid_ai_response' | 'invalid_draft' | 'unreadable_pdf' | 'extraction_error';
export type ImportResource = {
readonly id: number,
readonly title: string,
readonly module: Module,
readonly status: ImportStatus,
readonly fileName: string | null,
readonly questionPages: PageRangeResource,
readonly answerPages: PageRangeResource | null,
readonly failureCode: ImportFailure | null,
readonly examVersionId: number | null,
readonly inputTokens: number | null,
readonly outputTokens: number | null,
readonly createdAt: string,
};
export type ImportStatus = 'uploaded' | 'extracting' | 'succeeded' | 'failed';
export type LearnerResource = {
readonly id: number,
readonly name: string,
readonly email: string,
};
export type LengthAwarePaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
total: number,
current_page: number,
first_page_url: string,
from: number | null,
last_page: number,
last_page_url: string,
next_page_url: string | null,
path: string,
per_page: number,
prev_page_url: string | null,
to: number | null,
},
};
export type LengthAwarePaginatorInterface<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type MasteryOverviewResource = {
readonly questionTypes: QuestionTypeMasteryResource[],
readonly weaknesses: QuestionTypeMasteryResource[],
readonly window: number,
readonly minSampleSize: number,
readonly weaknessBelow: number,
};
export type Module = 'academic' | 'general_training';
export type OptionResource = {
readonly label: string,
readonly text: string,
};
export type PageRangeResource = {
readonly from: number,
readonly to: number,
};
export type PaginatedDataCollection<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type PracticeRecommendationResource = {
readonly questionType: QuestionType,
readonly mastery: number,
readonly sampleSize: number,
readonly passages: RecommendedPassageResource[],
};
export type QuestionGroupResource = {
readonly id: number,
readonly position: number,
readonly questionType: QuestionType,
readonly instruction: string,
readonly options: OptionResource[] | null,
readonly wordLimit: WordLimitResource | null,
readonly questions: QuestionResource[],
};
export type QuestionResource = {
readonly id: number,
readonly number: number,
readonly prompt: string | null,
readonly options: OptionResource[] | null,
readonly acceptedAnswers: string[],
};
export type QuestionResultResource = {
readonly questionId: number,
readonly number: number,
readonly sectionId: number,
readonly questionType: QuestionType,
readonly prompt: string | null,
readonly answer: string | null,
readonly isCorrect: boolean,
readonly acceptedAnswers: string[],
};
export type QuestionType = 'true_false_not_given' | 'yes_no_not_given' | 'multiple_choice' | 'multiple_choice_multi' | 'matching_headings' | 'matching_information' | 'matching_features' | 'matching_sentence_endings' | 'sentence_completion' | 'summary_completion' | 'summary_completion_from_list' | 'diagram_label_completion' | 'short_answer';
export type QuestionTypeMasteryResource = {
readonly questionType: QuestionType,
readonly mastery: number | null,
readonly sampleSize: number,
readonly hasEnoughData: boolean,
readonly isWeakness: boolean,
};
export type QuestionTypeResultResource = {
readonly questionType: QuestionType,
readonly correct: number,
readonly total: number,
};
export type RecommendedPassageResource = {
readonly examId: number,
readonly examTitle: string,
readonly examVersionId: number,
readonly sectionId: number,
readonly position: number,
readonly title: string | null,
readonly questionCount: number,
readonly lastPractisedAt: string | null,
};
export type SavedAnswerResource = {
readonly questionId: number,
readonly answer: string | null,
readonly savedAt: string,
};
export type SectionResource = {
readonly id: number,
readonly position: number,
readonly title: string | null,
readonly passage: string | null,
readonly groups: QuestionGroupResource[],
};
export type Skill = 'reading' | 'listening' | 'writing' | 'speaking';
export type SubmittedAttemptResource = {
readonly id: number,
readonly status: AttemptStatus,
readonly rawScore: number | null,
readonly questionCount: number | null,
readonly band: number | null,
};
export type WordLimitResource = {
readonly maxWords: number,
readonly allowsNumber: boolean,
};
export type WritingBandPointResource = {
readonly submissionId: number,
readonly band: number,
readonly gradedAt: string,
};
export type WritingCriterion = 'task_response' | 'coherence_cohesion' | 'lexical_resource' | 'grammatical_range';
export type WritingIssueResource = {
readonly excerpt: string,
readonly suggestion: string,
readonly explanation: string,
};
export type WritingStatus = 'submitted' | 'grading' | 'graded' | 'failed';
export type WritingSubmissionResource = {
readonly id: number,
readonly prompt: string,
readonly essay: string,
readonly wordCount: number,
readonly status: WritingStatus,
readonly overallBand: number | null,
readonly criteria: CriterionScoreResource[] | null,
readonly failureCode: GradingFailure | null,
readonly submittedAt: string,
readonly gradedAt: string | null,
};
export type WritingSubmissionSummaryResource = {
readonly id: number,
readonly prompt: string,
readonly wordCount: number,
readonly status: WritingStatus,
readonly overallBand: number | null,
readonly submittedAt: string,
};
