export type LaravelValidationErrors = Record<string, string[]>;

export type LaravelErrorResponse = {
    message?: string;
    errors?: LaravelValidationErrors;
};
