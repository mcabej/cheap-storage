import { Head, router, usePage } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { index as listingsIndex } from '@/actions/App/Http/Controllers/ListingController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Pagination,
    PaginationContent,
    PaginationItem,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type Listing = {
    id: number;
    title: string;
    brand: string | null;
    technology: string;
    condition: string;
    capacity_gb: number;
    price: number;
    price_per_tb: number;
    currency: string;
    shop: string;
    source: string;
    url: string;
};

type Option = { value: string; label: string };

type Filters = {
    technology: string | null;
    condition: string | null;
    source: string | null;
    min_tb: string | null;
    max_tb: string | null;
};

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Props = {
    listings: Paginated<Listing>;
    filters: Filters;
    technologies: Option[];
    conditions: Option[];
    sources: Option[];
};

const ANY = 'any';

function formatMoney(minorUnits: number, currency: string): string {
    return new Intl.NumberFormat('en-GB', {
        style: 'currency',
        currency,
    }).format(minorUnits / 100);
}

function formatCapacity(capacityGb: number): string {
    return capacityGb >= 1000
        ? `${Number((capacityGb / 1000).toFixed(2))} TB`
        : `${capacityGb} GB`;
}

function visit(filters: Filters): void {
    const query = Object.fromEntries(
        Object.entries(filters).filter(
            ([, value]) => value !== null && value !== '',
        ),
    );

    router.get(listingsIndex.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function FilterSelect({
    id,
    label,
    value,
    options,
    anyLabel,
    onChange,
}: {
    id: string;
    label: string;
    value: string | null;
    options: Option[];
    anyLabel: string;
    onChange: (value: string | null) => void;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Select
                value={value ?? ANY}
                onValueChange={(selected) =>
                    onChange(selected === ANY ? null : selected)
                }
            >
                <SelectTrigger id={id} className="w-40">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value={ANY}>{anyLabel}</SelectItem>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

export default function ListingsIndex({
    listings,
    filters,
    technologies,
    conditions,
    sources,
}: Props) {
    const { errors } = usePage().props;
    const [minTb, setMinTb] = useState(filters.min_tb ?? '');
    const [maxTb, setMaxTb] = useState(filters.max_tb ?? '');

    const applyCapacity = (event: FormEvent) => {
        event.preventDefault();
        visit({ ...filters, min_tb: minTb, max_tb: maxTb });
    };

    const reset = () => {
        setMinTb('');
        setMaxTb('');
        visit({
            technology: null,
            condition: null,
            source: null,
            min_tb: null,
            max_tb: null,
        });
    };

    return (
        <>
            <Head title="Listings" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Listings"
                    description="Every drive from every source, cheapest per terabyte first."
                />

                <div className="flex flex-wrap items-end gap-4">
                    <FilterSelect
                        id="technology"
                        label="Type"
                        value={filters.technology}
                        options={technologies}
                        anyLabel="HDD and SSD"
                        onChange={(technology) =>
                            visit({ ...filters, technology })
                        }
                    />
                    <FilterSelect
                        id="condition"
                        label="Condition"
                        value={filters.condition}
                        options={conditions}
                        anyLabel="Any condition"
                        onChange={(condition) =>
                            visit({ ...filters, condition })
                        }
                    />
                    <FilterSelect
                        id="source"
                        label="Source"
                        value={filters.source}
                        options={sources}
                        anyLabel="All sources"
                        onChange={(source) => visit({ ...filters, source })}
                    />

                    <form
                        onSubmit={applyCapacity}
                        className="flex items-end gap-2"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="min_tb">Min TB</Label>
                            <Input
                                id="min_tb"
                                type="number"
                                min={0}
                                step="any"
                                inputMode="decimal"
                                className="w-24"
                                value={minTb}
                                onChange={(event) =>
                                    setMinTb(event.target.value)
                                }
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="max_tb">Max TB</Label>
                            <Input
                                id="max_tb"
                                type="number"
                                min={0}
                                step="any"
                                inputMode="decimal"
                                className="w-24"
                                value={maxTb}
                                onChange={(event) =>
                                    setMaxTb(event.target.value)
                                }
                            />
                        </div>
                        <Button type="submit" variant="secondary">
                            Apply
                        </Button>
                    </form>

                    <Button variant="ghost" onClick={reset}>
                        Reset
                    </Button>
                </div>

                <InputError message={errors.min_tb ?? errors.max_tb} />

                <p className="text-sm text-muted-foreground">
                    {listings.total === 0
                        ? 'No listings match these filters.'
                        : `Showing ${listings.from}–${listings.to} of ${listings.total.toLocaleString('en-GB')} listings.`}
                </p>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead className="text-right">Per TB</TableHead>
                            <TableHead className="text-right">Price</TableHead>
                            <TableHead className="text-right">
                                Capacity
                            </TableHead>
                            <TableHead>Drive</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Condition</TableHead>
                            <TableHead>Shop</TableHead>
                            <TableHead>Source</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {listings.data.map((listing) => (
                            <TableRow key={listing.id}>
                                <TableCell className="text-right font-medium tabular-nums">
                                    {formatMoney(
                                        listing.price_per_tb,
                                        listing.currency,
                                    )}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {formatMoney(
                                        listing.price,
                                        listing.currency,
                                    )}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {formatCapacity(listing.capacity_gb)}
                                </TableCell>
                                <TableCell className="max-w-md whitespace-normal">
                                    <a
                                        href={listing.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex items-start gap-1 hover:underline"
                                    >
                                        <span>{listing.title}</span>
                                        <ExternalLink className="mt-0.5 size-3.5 shrink-0" />
                                    </a>
                                </TableCell>
                                <TableCell>
                                    <Badge variant="outline">
                                        {listing.technology}
                                    </Badge>
                                </TableCell>
                                <TableCell>{listing.condition}</TableCell>
                                <TableCell>{listing.shop}</TableCell>
                                <TableCell>{listing.source}</TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>

                {listings.last_page > 1 && (
                    <Pagination>
                        <PaginationContent>
                            <PaginationItem>
                                <PaginationPrevious
                                    href={listings.prev_page_url ?? undefined}
                                    aria-disabled={!listings.prev_page_url}
                                    className={
                                        listings.prev_page_url
                                            ? undefined
                                            : 'pointer-events-none opacity-50'
                                    }
                                    onClick={(event) => {
                                        event.preventDefault();

                                        if (listings.prev_page_url) {
                                            router.get(listings.prev_page_url);
                                        }
                                    }}
                                />
                            </PaginationItem>
                            <PaginationItem className="px-3 text-sm text-muted-foreground">
                                Page {listings.current_page} of{' '}
                                {listings.last_page}
                            </PaginationItem>
                            <PaginationItem>
                                <PaginationNext
                                    href={listings.next_page_url ?? undefined}
                                    aria-disabled={!listings.next_page_url}
                                    className={
                                        listings.next_page_url
                                            ? undefined
                                            : 'pointer-events-none opacity-50'
                                    }
                                    onClick={(event) => {
                                        event.preventDefault();

                                        if (listings.next_page_url) {
                                            router.get(listings.next_page_url);
                                        }
                                    }}
                                />
                            </PaginationItem>
                        </PaginationContent>
                    </Pagination>
                )}
            </div>
        </>
    );
}

ListingsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Listings',
            href: listingsIndex(),
        },
    ],
};
