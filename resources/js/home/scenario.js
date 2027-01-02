export function scenario(plot, lower) {
    const kg = (plot ? 1800 : 4000) * (lower ? 9 : 10) / 10;
    const gross = kg * 2000;
    const costs = plot ? 2300000 : 4500000;
    return [kg, gross, costs, gross - costs];
}
