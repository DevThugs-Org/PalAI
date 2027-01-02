export function passwordState(value) {
    const length = [...value].length;
    const bytes = new TextEncoder().encode(value).length;
    return { length, valid:length >= 15 && bytes <= 72 && !value.includes('\0') };
}
