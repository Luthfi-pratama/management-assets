import { cn } from '@/lib/utils';
import { FileIcon, Trash2, UploadCloud } from 'lucide-react';
import React, { useRef, useState } from 'react';

interface FileDropzoneProps {
    accept?: string;
    maxSizeMb?: number;
    multiple?: boolean;
    onFilesSelected?: (files: File[]) => void;
    label?: string;
    description?: string;
    className?: string;
}

export const FileDropzone: React.FC<FileDropzoneProps> = ({
    accept = 'image/*,application/pdf',
    maxSizeMb = 10,
    multiple = false,
    onFilesSelected,
    label = 'Pilih berkas atau seret ke sini',
    description = `Maksimal ${maxSizeMb} MB per berkas`,
    className,
}) => {
    const inputRef = useRef<HTMLInputElement>(null);
    const [selectedFiles, setSelectedFiles] = useState<File[]>([]);
    const [isDragging, setIsDragging] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const handleFiles = (files: FileList | null) => {
        if (!files || files.length === 0) return;
        setError(null);

        const newFiles: File[] = [];
        const maxBytes = maxSizeMb * 1024 * 1024;

        for (let i = 0; i < files.length; i++) {
            const f = files[i];
            if (f.size > maxBytes) {
                setError(
                    `Berkas "${f.name}" melebihi ukuran maksimal ${maxSizeMb} MB.`,
                );
                return;
            }
            newFiles.push(f);
        }

        const updated = multiple ? [...selectedFiles, ...newFiles] : newFiles;
        setSelectedFiles(updated);
        onFilesSelected?.(updated);
    };

    const removeFile = (index: number) => {
        const updated = selectedFiles.filter((_, i) => i !== index);
        setSelectedFiles(updated);
        onFilesSelected?.(updated);
    };

    return (
        <div className={cn('space-y-3', className)}>
            <div
                onClick={() => inputRef.current?.click()}
                onDragOver={(e) => {
                    e.preventDefault();
                    setIsDragging(true);
                }}
                onDragLeave={() => setIsDragging(false)}
                onDrop={(e) => {
                    e.preventDefault();
                    setIsDragging(false);
                    handleFiles(e.dataTransfer.files);
                }}
                className={cn(
                    'flex cursor-pointer flex-col items-center justify-center rounded-[var(--radius-md)] border-2 border-dashed p-6 text-center transition-colors',
                    isDragging
                        ? 'border-[var(--color-primary)] bg-[var(--color-primary-soft)]'
                        : 'border-[var(--color-border-strong)] bg-white hover:bg-[var(--color-surface-muted)]',
                )}
            >
                <input
                    ref={inputRef}
                    type="file"
                    accept={accept}
                    multiple={multiple}
                    className="hidden"
                    onChange={(e) => handleFiles(e.target.files)}
                />
                <div className="mb-2 flex h-10 w-10 items-center justify-center rounded-full bg-[var(--color-surface-muted)] text-[var(--color-text-secondary)]">
                    <UploadCloud className="h-5 w-5" />
                </div>
                <div className="text-sm font-medium text-[var(--color-text)]">
                    {label}
                </div>
                <div className="mt-1 text-xs text-[var(--color-text-muted)]">
                    {description}
                </div>
            </div>

            {error && (
                <div className="text-xs text-[var(--color-danger)]">
                    {error}
                </div>
            )}

            {selectedFiles.length > 0 && (
                <div className="space-y-2">
                    {selectedFiles.map((file, idx) => (
                        <div
                            key={idx}
                            className="flex items-center justify-between rounded-[var(--radius-sm)] border border-[var(--color-border)] bg-[var(--color-surface-muted)] p-2.5 text-xs"
                        >
                            <div className="flex items-center gap-2 overflow-hidden">
                                <FileIcon className="h-4 w-4 shrink-0 text-[var(--color-text-muted)]" />
                                <span className="truncate font-medium text-[var(--color-text)]">
                                    {file.name}
                                </span>
                                <span className="shrink-0 tabular-nums text-[var(--color-text-muted)]">
                                    ({(file.size / 1024).toFixed(1)} KB)
                                </span>
                            </div>
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    removeFile(idx);
                                }}
                                className="p-1 text-[var(--color-text-muted)] hover:text-[var(--color-danger)]"
                                aria-label="Hapus berkas"
                            >
                                <Trash2 className="h-4 w-4" />
                            </button>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
};
