export default function halfDay(status, reason) {
    return {
        away: status !== 'present',
        reason,
        get words() {
            return this.reason.match(/[\p{L}\p{N}][\p{L}\p{M}\p{N}]*(?:['’-][\p{L}\p{N}][\p{L}\p{M}\p{N}]*)*/gu)?.length ?? 0;
        },
        get validReason() {
            const count = this.words;
            return count >= 15 && count <= 500;
        },
        resetHalf() {
            this.away = status !== 'present';
            this.reason = reason;
        },
    };
}
