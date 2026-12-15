export function createRequestSequence() {
  let sequence = 0

  return {
    next: () => ++sequence,
    isCurrent: (candidate: number) => candidate === sequence
  }
}
