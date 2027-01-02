/* Matches the peso pattern in ReviewLossRequest. Returns whole centavos or null. */
export function centavos(value) {
    const match = /^(\d{1,13})(?:\.(\d{1,2}))?$/.exec(value.trim());
    return match ? BigInt(match[1]) * 100n + BigInt((match[2] ?? '').padEnd(2, '0')) : null;
}
